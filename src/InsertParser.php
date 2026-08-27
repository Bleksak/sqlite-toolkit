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
        ?Token &$token,
        array $ctes,
        Token $startTok,
    ): Insert {
        \assert($token instanceof Token);
        $keyword = $token;
        $token = $this->parser->next();

        if ($keyword->kind === TokenKind::Replace) {
            $policy = new ConflictPolicy(
                kind: ConflictPolicyKind::Replace,
                start: $keyword->start,
                end: $keyword->end,
            );
        } else {
            $policy = $this->parseOrConflict($token);
        }

        $token = $this->parser->eat(TokenKind::Into);

        [$table, $db, $alias] = $this->parser->create->parseXFullname($token);

        $columns = [];

        if ($token?->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();
            $columns = [$this->parser->parseName($token)];

            while ($token?->kind === TokenKind::Comma) {
                $token = $this->parser->next();
                $columns[] = $this->parser->parseName($token);
            }

            $token = $this->parser->eat(TokenKind::RightParen);
        }

        $sourceTok = $token;

        if (
            $sourceTok !== null
            && $sourceTok->kind === TokenKind::Default
            && $this->parser->peekAt(1)?->kind === TokenKind::Values
        ) {
            $token = $this->parser->next();
            \assert($token instanceof Token);
            $valuesTok = $token->end;
            $token = $this->parser->next();
            $source = new DefaultValues(
                start: $sourceTok->start,
                end: $valuesTok,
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
    public function parseUpsert(?Token &$token): Upsert
    {
        \assert($token instanceof Token);

        $on = $token->start;
        $token = $this->parser->eat(TokenKind::On);
        $token = $this->parser->eat(TokenKind::Conflict);

        $target = [];
        $targetWhere = null;

        if ($token?->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();
            $target = $this->parser->select->parseSortItems($token);
            $token = $this->parser->eat(TokenKind::RightParen);
        }

        if ($token?->kind === TokenKind::Where) {
            $token = $this->parser->next();
            $targetWhere = $this->parser->expression->parseExpr($token);
        }

        \assert($token instanceof Token);

        $do = $token->start;
        $token = $this->parser->eat(TokenKind::Do);

        if ($token?->kind === TokenKind::Nothing) {
            \assert($token instanceof Token);
            $nothing = $token->end;
            $token = $this->parser->next();
            $action = new DoNothing(start: $do, end: $nothing);
        } else {
            $token = $this->parser->eat(TokenKind::Update);
            $token = $this->parser->eat(TokenKind::Set);
            $sets = $this->parser->update->parseSetItems($token);
            $where = null;

            if ($token?->kind === TokenKind::Where) {
                $token = $this->parser->next();
                $where = $this->parser->expression->parseExpr($token);
            }

            $endTok = $where ?? $sets[\count($sets) - 1];
            $action = new DoUpdate(
                sets: $sets,
                where: $where,
                start: $do,
                end: $endTok->end,
            );
        }

        return new Upsert(
            target: $target,
            targetWhere: $targetWhere,
            action: $action,
            start: $on,
            end: $action->end,
        );
    }

    /**
     * Parses the optional `ON CONFLICT <conflict-type>`.
     *
     * @throws ParseError
     */
    public function parseOnConflict(?Token &$token): ?ConflictPolicy
    {
        if (!($token?->kind === TokenKind::On)) {
            return null;
        }

        \assert($token instanceof Token);
        $on = $token->start;
        $token = $this->parser->next();
        $token = $this->parser->eat(TokenKind::Conflict);
        \assert($token instanceof Token);
        $tok = $token;
        $token = $this->parser->next();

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

        return new ConflictPolicy(kind: $kind, start: $on, end: $tok->end);
    }

    /**
     * Parses the optional `OR <conflict-type>` after the INSERT/UPDATE keyword.
     */
    public function parseOrConflict(?Token &$token): ?ConflictPolicy
    {
        if (!($token?->kind === TokenKind::Or)) {
            return null;
        }

        $token = $this->parser->next();
        \assert($token instanceof Token);
        $orTok = $token;
        $token = $this->parser->next();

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
