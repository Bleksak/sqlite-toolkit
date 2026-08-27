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
    public function parseInsert(array $ctes, Token $startTok): Insert
    {
        $keyword = $this->parser->take();

        if ($keyword->kind === TokenKind::Replace) {
            $policy = new ConflictPolicy(
                kind: ConflictPolicyKind::Replace,
                start: $keyword->start,
                end: $keyword->end,
            );
        } else {
            $policy = $this->parseOrConflict();
        }

        $this->parser->eat(TokenKind::Into);

        [$table, $db, $alias] = $this->parser->create->parseXFullname();

        $columns = [];

        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $this->parser->next();
            $columns = [$this->parser->parseName()];

            while ($this->parser->current()?->kind === TokenKind::Comma) {
                $this->parser->next();
                $columns[] = $this->parser->parseName();
            }

            $this->parser->eat(TokenKind::RightParen);
        }

        $sourceTok = $this->parser->current();

        if (
            $sourceTok !== null
            && $sourceTok->kind === TokenKind::Default
            && $this->parser->peekAt(1)?->kind === TokenKind::Values
        ) {
            $this->parser->next();
            $valuesTok = $this->parser->take()->end;
            $source = new DefaultValues(
                start: $sourceTok->start,
                end: $valuesTok,
            );
        } elseif ($sourceTok?->kind === TokenKind::Values) {
            $values = $this->parser->select->parseValues();
            $source = new ValuesSource(
                rows: $values->rows,
                start: $values->start,
                end: $values->end,
            );
        } else {
            $select = $this->parser->select->parseSelect();
            $source = new SelectSource(
                select: $select,
                start: $select->start,
                end: $select->end,
            );
        }

        $upserts = [];

        while ($this->parser->current()?->kind === TokenKind::On) {
            $upserts[] = $this->parseUpsert();
        }

        $returning = $this->parser->update->parseReturning();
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
    public function parseUpsert(): Upsert
    {
        $on = $this->parser->eat(TokenKind::On)->start;
        $this->parser->eat(TokenKind::Conflict);

        $target = [];
        $targetWhere = null;

        if ($this->parser->current()?->kind === TokenKind::LeftParen) {
            $this->parser->next();
            $target = $this->parser->select->parseSortItems();
            $this->parser->eat(TokenKind::RightParen);
        }

        if ($this->parser->current()?->kind === TokenKind::Where) {
            $this->parser->next();
            $targetWhere = $this->parser->expression->parseExpr();
        }

        $do = $this->parser->eat(TokenKind::Do)->start;

        if ($this->parser->current()?->kind === TokenKind::Nothing) {
            $nothing = $this->parser->take()->end;
            $action = new DoNothing(start: $do, end: $nothing);
        } else {
            $this->parser->eat(TokenKind::Update);
            $this->parser->eat(TokenKind::Set);
            $sets = $this->parser->update->parseSetItems();
            $where = null;

            if ($this->parser->current()?->kind === TokenKind::Where) {
                $this->parser->next();
                $where = $this->parser->expression->parseExpr();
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
    public function parseOnConflict(): ?ConflictPolicy
    {
        if (!($this->parser->current()?->kind === TokenKind::On)) {
            return null;
        }

        $on = $this->parser->take()->start;
        $this->parser->eat(TokenKind::Conflict);
        $policyTok = $this->parser->take();

        $kind = match (true) {
            $policyTok->kind === TokenKind::Rollback
                => ConflictPolicyKind::Rollback,
            $policyTok->kind === TokenKind::Abort => ConflictPolicyKind::Abort,
            $policyTok->kind === TokenKind::Fail => ConflictPolicyKind::Fail,
            $policyTok->kind === TokenKind::Ignore
                => ConflictPolicyKind::Ignore,
            $policyTok->kind === TokenKind::Replace
                => ConflictPolicyKind::Replace,
            default => throw $this->parser->error(
                'expected conflict policy',
                $policyTok,
            ),
        };

        return new ConflictPolicy(
            kind: $kind,
            start: $on,
            end: $policyTok->end,
        );
    }

    /**
     * Parses the optional `OR <conflict-type>` after the INSERT/UPDATE keyword.
     */
    public function parseOrConflict(): ?ConflictPolicy
    {
        if (!($this->parser->current()?->kind === TokenKind::Or)) {
            return null;
        }

        $this->parser->next();
        $policyTok = $this->parser->take();

        $kind = match (true) {
            $policyTok->kind === TokenKind::Rollback
                => ConflictPolicyKind::Rollback,
            $policyTok->kind === TokenKind::Abort => ConflictPolicyKind::Abort,
            $policyTok->kind === TokenKind::Fail => ConflictPolicyKind::Fail,
            $policyTok->kind === TokenKind::Ignore
                => ConflictPolicyKind::Ignore,
            $policyTok->kind === TokenKind::Replace
                => ConflictPolicyKind::Replace,
            default => throw $this->parser->error(
                'expected conflict policy',
                $policyTok,
            ),
        };

        return new ConflictPolicy(
            kind: $kind,
            start: $policyTok->start,
            end: $policyTok->end,
        );
    }
}
