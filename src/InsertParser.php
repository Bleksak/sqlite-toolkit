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
        $keyword = $this->parser->advance();

        if ($keyword->kind === TokenKind::Replace) {
            $policy = new ConflictPolicy(
                kind: ConflictPolicyKind::Replace,
                start: $keyword->start,
                end: $keyword->end,
            );
        } else {
            $policy = $this->parseOrConflict();
        }

        $this->parser->expect(TokenKind::Into);

        [$table, $db, $alias] = $this->parser->create->parseXFullname();

        $columns = [];

        if ($this->parser->peek()?->kind === TokenKind::LeftParen) {
            $this->parser->advance();
            $columns = [$this->parser->parseName()];

            while ($this->parser->peek()?->kind === TokenKind::Comma) {
                $this->parser->advance();
                $columns[] = $this->parser->parseName();
            }

            $this->parser->expect(TokenKind::RightParen);
        }

        $sourceTok = $this->parser->peek();

        if (
            $sourceTok !== null
            && $sourceTok->kind === TokenKind::Default
            && $this->parser->peekAt(1)?->kind === TokenKind::Values
        ) {
            $this->parser->advance();
            $valuesTok = $this->parser->advance();
            $source = new DefaultValues(
                start: $sourceTok->start,
                end: $valuesTok->end,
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

        while ($this->parser->peek()?->kind === TokenKind::On) {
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
        $on = $this->parser->expect(TokenKind::On);
        $this->parser->expect(TokenKind::Conflict);

        $target = [];
        $targetWhere = null;

        if ($this->parser->peek()?->kind === TokenKind::LeftParen) {
            $this->parser->advance();
            $target = $this->parser->select->parseSortItems();
            $this->parser->expect(TokenKind::RightParen);
        }

        if ($this->parser->peek()?->kind === TokenKind::Where) {
            $this->parser->advance();
            $targetWhere = $this->parser->expression->parseExpr();
        }

        $do = $this->parser->expect(TokenKind::Do);

        if ($this->parser->peek()?->kind === TokenKind::Nothing) {
            $nothing = $this->parser->advance();
            $action = new DoNothing(start: $do->start, end: $nothing->end);
        } else {
            $this->parser->expect(TokenKind::Update);
            $this->parser->expect(TokenKind::Set);
            $sets = $this->parser->update->parseSetItems();
            $where = null;

            if ($this->parser->peek()?->kind === TokenKind::Where) {
                $this->parser->advance();
                $where = $this->parser->expression->parseExpr();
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
    public function parseOnConflict(): ?ConflictPolicy
    {
        if (!($this->parser->peek()?->kind === TokenKind::On)) {
            return null;
        }

        $on = $this->parser->advance();
        $this->parser->expect(TokenKind::Conflict);
        $tok = $this->parser->advance();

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
    public function parseOrConflict(): ?ConflictPolicy
    {
        if (!($this->parser->peek()?->kind === TokenKind::Or)) {
            return null;
        }

        $this->parser->advance();
        $orTok = $this->parser->advance();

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
