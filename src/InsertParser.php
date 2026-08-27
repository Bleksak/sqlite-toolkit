<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\DefaultValues;
use Bleksak\SqliteParser\Ast\DoNothing;
use Bleksak\SqliteParser\Ast\DoUpdate;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Insert;
use Bleksak\SqliteParser\Ast\SelectSource;
use Bleksak\SqliteParser\Ast\Upsert;
use Bleksak\SqliteParser\Ast\ValuesSource;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The INSERT statement and its upsert clause.
 */
final class InsertParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * @param list<Cte> $ctes
     */
    public function parseInsert(
        #[\SensitiveParameter]
        ?Token &$token,
        array $ctes,
        Token $startTok,
    ): Insert {
        $keyword = $this->parser->next($token);

        if ($keyword->kind === TokenKind::Replace) {
            $policy = new ConflictPolicy(
                kind: ConflictPolicyKind::Replace,
                start: $keyword->start,
                end: $keyword->end,
            );
        } else {
            $policy = $this->parseOrConflict($token);
        }

        $this->parser->eat($token, TokenKind::Into);

        [$table, $db, $alias] = $this->parser->create->parseXFullname($token);

        $columns = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);
            $columns = [$this->parser->parseName($token)];

            while ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                $columns[] = $this->parser->parseName($token);
            }

            $this->parser->eat($token, TokenKind::RightParen);
        }

        $sourceTok = $token;

        if (
            $sourceTok !== null
            && $sourceTok->kind === TokenKind::Default
            && $this->parser->peekAt(1)?->kind === TokenKind::Values
        ) {
            $this->parser->next($token);
            $valuesTok = $this->parser->next($token);
            $source = new DefaultValues(
                start: $sourceTok->start,
                end: $valuesTok->end,
            );
        } elseif ($sourceTok?->kind === TokenKind::Values) {
            $values = $this->parser->select->parseValues($token);
            $source = new ValuesSource(
                rows: $values->rows,
                start: $values->start,
                end: $values->end,
            );
        } else {
            $select = $this->parser->select->parseSelect($token);
            $source = new SelectSource(
                select: $select,
                start: $select->start,
                end: $select->end,
            );
        }

        $upserts = [];

        while ($token?->kind === TokenKind::On) {
            $upserts[] = $this->parseUpsert($token);
        }

        $returning = $this->parser->update->parseReturning($token);
        $end = $source->end;

        if ($upserts !== []) {
            $end = $upserts[\count($upserts) - 1]->end;
        }

        if ($returning !== []) {
            $end = $returning[\count($returning) - 1]->end;
        }

        return new Insert(
            ctes: $ctes,
            table: $table,
            db: $db,
            alias: $alias,
            policy: $policy,
            columns: $columns,
            source: $source,
            upserts: $upserts,
            returning: $returning,
            start: $startTok->start,
            end: $end,
        );
    }

    /**
     * @throws ParseError
     */
    public function parseUpsert(#[\SensitiveParameter] ?Token &$token): Upsert
    {
        $on = $this->parser->eat($token, TokenKind::On);
        $this->parser->eat($token, TokenKind::Conflict);

        $target = [];
        $targetWhere = null;

        if ($token?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);
            $target = $this->parser->select->parseSortItems($token);
            $this->parser->eat($token, TokenKind::RightParen);
        }

        if ($token?->kind === TokenKind::Where) {
            $this->parser->next($token);
            $targetWhere = $this->parser->expression->parseExpr($token);
        }

        $do = $this->parser->eat($token, TokenKind::Do);

        if ($token?->kind === TokenKind::Nothing) {
            $nothing = $this->parser->next($token);
            $action = new DoNothing(start: $do->start, end: $nothing->end);
        } else {
            $this->parser->eat($token, TokenKind::Update);
            $this->parser->eat($token, TokenKind::Set);
            $sets = $this->parser->update->parseSetItems($token);
            $where = null;

            if ($token?->kind === TokenKind::Where) {
                $this->parser->next($token);
                $where = $this->parser->expression->parseExpr($token);
            }

            $endTok = $where ?? $sets[\count($sets) - 1];
            $action = new DoUpdate(
                sets: $sets,
                where: $where,
                start: $do->start,
                end: $endTok->end,
            );
        }

        return new Upsert(
            target: $target,
            targetWhere: $targetWhere,
            action: $action,
            start: $on->start,
            end: $action->end,
        );
    }

    /**
     * Parses the optional `ON CONFLICT <conflict-type>`.
     *
     * @throws ParseError
     */
    public function parseOnConflict(
        #[\SensitiveParameter]
        ?Token &$token,
    ): ?ConflictPolicy {
        if (!($token?->kind === TokenKind::On)) {
            return null;
        }

        $on = $this->parser->next($token);
        $this->parser->eat($token, TokenKind::Conflict);
        $tok = $this->parser->next($token);

        $kind = match (true) {
            $tok->kind === TokenKind::Rollback => ConflictPolicyKind::Rollback,
            $tok->kind === TokenKind::Abort => ConflictPolicyKind::Abort,
            $tok->kind === TokenKind::Fail => ConflictPolicyKind::Fail,
            $tok->kind === TokenKind::Ignore => ConflictPolicyKind::Ignore,
            $tok->kind === TokenKind::Replace => ConflictPolicyKind::Replace,
            default => throw $this->parser->error(
                'expected conflict policy',
                $tok,
            ),
        };

        return new ConflictPolicy(
            kind: $kind,
            start: $on->start,
            end: $tok->end,
        );
    }

    /**
     * Parses the optional `OR <conflict-type>` after the INSERT/UPDATE keyword.
     */
    public function parseOrConflict(
        #[\SensitiveParameter]
        ?Token &$token,
    ): ?ConflictPolicy {
        if (!($token?->kind === TokenKind::Or)) {
            return null;
        }

        $this->parser->next($token);
        $orTok = $this->parser->next($token);

        $kind = match (true) {
            $orTok->kind === TokenKind::Rollback
                => ConflictPolicyKind::Rollback,
            $orTok->kind === TokenKind::Abort => ConflictPolicyKind::Abort,
            $orTok->kind === TokenKind::Fail => ConflictPolicyKind::Fail,
            $orTok->kind === TokenKind::Ignore => ConflictPolicyKind::Ignore,
            $orTok->kind === TokenKind::Replace => ConflictPolicyKind::Replace,
            default => throw $this->parser->error(
                'expected conflict policy',
                $orTok,
            ),
        };

        return new ConflictPolicy(
            kind: $kind,
            start: $orTok->start,
            end: $orTok->end,
        );
    }
}
