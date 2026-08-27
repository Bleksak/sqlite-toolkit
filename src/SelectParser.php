<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\CompoundTerm;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\Join;
use Bleksak\SqliteParser\Ast\Limit;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SelectOpInterface;
use Bleksak\SqliteParser\Ast\SingleSelect;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\Star;
use Bleksak\SqliteParser\Ast\Values;
use Bleksak\SqliteParser\Ast\WindowDefn;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The SELECT statement: select list, FROM and joins, ORDER BY, LIMIT, set operations and CTEs.
 */
final class SelectParser
{
    public function __construct(
        private readonly Parser $parser,
    ) {}

    /**
     * @throws ParseError
     */
    public function parseSelect(): Select
    {
        $startTok = $this->parser->peek();

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $ctes = [];
        $recursive = false;

        if ($startTok->kind === TokenKind::With) {
            $this->parser->advance();
            [$ctes, $recursive] = $this->parseCtes();
        }

        return $this->parseSelectCore($ctes, $recursive, $startTok);
    }

    /**
     * @param list<Cte> $ctes
     */
    public function parseSelectCore(
        array $ctes,
        bool $recursive,
        Token $startTok,
    ): Select {
        $body = $this->parseSelectOp();

        /** @var AbstractAstNode&SelectOpInterface $body */

        return new Select(
            ctes: $ctes,
            recursive: $recursive,
            body: $body,
            start: $startTok->start,
            end: $body->end,
        );
    }

    /**
     * Parses the CTE list after WITH.
     *
     * @return array{0: list<Cte>, 1: bool}
     *
     * @throws ParseError
     */
    public function parseCtes(): array
    {
        $recursive = false;

        if ($this->parser->peek()?->kind === TokenKind::Recursive) {
            $this->parser->advance();
            $recursive = true;
        }

        $ctes = [$this->parseCte()];

        while ($this->parser->peek()?->kind === TokenKind::Comma) {
            $this->parser->advance();
            $ctes[] = $this->parseCte();
        }

        return [$ctes, $recursive];
    }

    /**
     * @throws ParseError
     */
    private function parseCte(): Cte
    {
        $name = $this->parser->parseName();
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

        $this->parser->expect(TokenKind::As);

        $materialized = CteMaterialized::Any;
        $token = $this->parser->peek();

        if (
            $token?->kind === TokenKind::Not
            && $this->parser->peekAt(1)?->kind === TokenKind::Materialized
        ) {
            $this->parser->advance();
            $this->parser->advance();
            $materialized = CteMaterialized::No;
        } elseif ($token?->kind === TokenKind::Materialized) {
            $this->parser->advance();
            $materialized = CteMaterialized::Yes;
        }

        $this->parser->expect(TokenKind::LeftParen);
        $select = $this->parseSelect();
        $rp = $this->parser->expect(TokenKind::RightParen);

        return new Cte(
            name: $name,
            columns: $columns,
            materialized: $materialized,
            select: $select,
            start: $name->start,
            end: $rp->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSelectOp(): SelectOpInterface
    {
        $token = $this->parser->peek();

        if ($token?->kind === TokenKind::Select) {
            $first = $this->parseSingleSelect();
        } elseif ($token?->kind === TokenKind::Values) {
            $first = $this->parseValues();
        } else {
            throw $this->parser->error('expected SELECT or VALUES');
        }

        $terms = [];
        $next = $this->parser->peek();

        while (
            $next?->kind === TokenKind::Union
            || $next?->kind === TokenKind::Except
            || $next?->kind === TokenKind::Intersect
        ) {
            $opTok = $this->parser->advance();

            if (
                $opTok->kind === TokenKind::Union
                && $this->parser->peek()?->kind === TokenKind::All
            ) {
                $this->parser->advance();
                $op = CompoundOp::UnionAll;
            } else {
                $op = match (true) {
                    $opTok->kind === TokenKind::Union => CompoundOp::Union,
                    $opTok->kind === TokenKind::Except => CompoundOp::Except,
                    $opTok->kind === TokenKind::Intersect
                        => CompoundOp::Intersect,
                    default => throw $this->parser->error(
                        'unknown compound operator',
                        $opTok,
                    ),
                };
            }

            $token = $this->parser->peek();

            if ($token?->kind === TokenKind::Select) {
                $select = $this->parseSingleSelect();
            } elseif ($token?->kind === TokenKind::Values) {
                $select = $this->parseValues();
            } else {
                throw $this->parser->error('expected SELECT or VALUES');
            }

            $terms[] = new CompoundTerm(
                op: $op,
                select: $select,
                start: $opTok->start,
                end: $select->end,
            );

            $next = $this->parser->peek();
        }

        if ($terms === []) {
            return $first;
        }

        $last = $terms[\count($terms) - 1];

        return new CompoundSelect(
            first: $first,
            terms: $terms,
            start: $first->start,
            end: $last->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSingleSelect(): SingleSelect
    {
        $keyword = $this->parser->expect(TokenKind::Select);

        $distinct = Distinct::None;
        $token = $this->parser->peek();

        if ($token?->kind === TokenKind::Distinct) {
            $this->parser->advance();
            $distinct = Distinct::Distinct;
        } elseif ($token?->kind === TokenKind::All) {
            $this->parser->advance();
            $distinct = Distinct::All;
        }

        $items = $this->parseSelectItems();
        $from = $this->parseFrom();
        $where = null;

        if ($this->parser->peek()?->kind === TokenKind::Where) {
            $this->parser->advance();
            $where = $this->parser->expression->parseExpr();
        }

        $groupBy = [];
        $having = null;

        if ($this->parser->peek()?->kind === TokenKind::Group) {
            $this->parser->advance();
            $this->parser->expect(TokenKind::By);
            $groupBy[] = $this->parser->expression->parseExpr();

            while ($this->parser->peek()?->kind === TokenKind::Comma) {
                $this->parser->advance();
                $groupBy[] = $this->parser->expression->parseExpr();
            }

            if ($this->parser->peek()?->kind === TokenKind::Having) {
                $this->parser->advance();
                $having = $this->parser->expression->parseExpr();
            }
        }

        $window = [];

        if ($this->parser->peek()?->kind === TokenKind::Window) {
            $this->parser->advance();
            $wName = $this->parser->parseName();
            $this->parser->expect(TokenKind::As);
            $wSpec = $this->parser->window->parseWindowSpec();

            $window[] = new WindowDefn(
                name: $wName,
                spec: $wSpec,
                start: $wName->start,
                end: $wSpec->end,
            );

            while ($this->parser->peek()?->kind === TokenKind::Comma) {
                $this->parser->advance();
                $wName = $this->parser->parseName();
                $this->parser->expect(TokenKind::As);
                $wSpec = $this->parser->window->parseWindowSpec();

                $window[] = new WindowDefn(
                    name: $wName,
                    spec: $wSpec,
                    start: $wName->start,
                    end: $wSpec->end,
                );
            }
        }

        $orderBy = [];

        if ($this->parser->peek()?->kind === TokenKind::Order) {
            $this->parser->advance();
            $this->parser->expect(TokenKind::By);
            $orderBy = $this->parseSortItems();
        }

        $limit = null;

        if ($this->parser->peek()?->kind === TokenKind::Limit) {
            $limit = $this->parseLimit();
        }

        $end = $items[\count($items) - 1]->end;

        if ($from !== []) {
            $end = $from[\count($from) - 1]->end;
        }

        if ($where !== null) {
            $end = $where->end;
        }

        if ($groupBy !== []) {
            $end = $groupBy[\count($groupBy) - 1]->end;
        }

        if ($orderBy !== []) {
            $end = $orderBy[\count($orderBy) - 1]->end;
        }

        if ($having !== null) {
            $end = $having->end;
        }

        if ($window !== []) {
            $end = $window[\count($window) - 1]->end;
        }

        if ($limit !== null) {
            $end = $limit->end;
        }

        return new SingleSelect(
            distinct: $distinct,
            items: $items,
            from: $from,
            where: $where,
            groupBy: $groupBy,
            having: $having,
            window: $window,
            orderBy: $orderBy,
            limit: $limit,
            start: $keyword->start,
            end: $end,
        );
    }

    /**
     * Parses a keyword token that is used as a plain identifier.
     */
    private function parseKeywordName(#[\SensitiveParameter] Token $token): Name
    {
        $this->parser->advance();

        return new Name(
            text: $token->text,
            quoted: false,
            start: $token->start,
            end: $token->end,
        );
    }

    /**
     * @return array{0: list<AbstractExpr>, 1: Token}
     *
     * @throws ParseError
     */
    private function parseValueRow(): array
    {
        $this->parser->expect(TokenKind::LeftParen);
        $row = [];

        if (!($this->parser->peek()?->kind === TokenKind::RightParen)) {
            $row[] = $this->parser->expression->parseExpr();

            while ($this->parser->peek()?->kind === TokenKind::Comma) {
                $this->parser->advance();
                $row[] = $this->parser->expression->parseExpr();
            }
        }

        $rp = $this->parser->expect(TokenKind::RightParen);

        return [$row, $rp];
    }

    /**
     * @throws ParseError
     */
    public function parseValues(): Values
    {
        $keyword = $this->parser->expect(TokenKind::Values);
        $rows = [];
        [$row, $rp] = $this->parseValueRow();
        $rows[] = $row;
        $end = $rp->end;

        while ($this->parser->peek()?->kind === TokenKind::Comma) {
            $this->parser->advance();
            [$row, $rp] = $this->parseValueRow();
            $rows[] = $row;
            $end = $rp->end;
        }

        return new Values(rows: $rows, start: $keyword->start, end: $end);
    }

    /**
     * @return list<SelectItem>
     */
    public function parseSelectItems(): array
    {
        $items = [$this->parseSelectItem()];

        while ($this->parser->peek()?->kind === TokenKind::Comma) {
            $this->parser->advance();
            $items[] = $this->parseSelectItem();
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSelectItem(): SelectItem
    {
        $token = $this->parser->peek();

        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token->kind === TokenKind::Star) {
            $this->parser->advance();

            return new SelectItem(
                expr: new Star(start: $start, end: $token->end),
                starTable: null,
                alias: null,
                start: $start,
                end: $token->end,
            );
        }

        if (
            $this->parser->isName($token)
            && $this->parser->peekAt(1)?->kind === TokenKind::Dot
            && $this->parser->peekAt(2)?->kind === TokenKind::Star
        ) {
            $name = $this->parser->parseName();
            $this->parser->advance();
            $star = $this->parser->advance();

            return new SelectItem(
                expr: null,
                starTable: $name,
                alias: null,
                start: $start,
                end: $star->end,
            );
        }

        $expr = $this->parser->expression->parseExpr();

        return $this->finishSelectItem($expr, $start);
    }

    /**
     * @return list<SortItem>
     *
     * @throws ParseError
     */
    public function parseSortItems(): array
    {
        $items = [$this->parseSortItem()];

        while ($this->parser->peek()?->kind === TokenKind::Comma) {
            $this->parser->advance();
            $items[] = $this->parseSortItem();
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSortItem(): SortItem
    {
        $start = $this->parser->peek();

        if ($start === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $expr = $this->parser->expression->parseExpr();
        $order = null;
        $nulls = null;
        $last = $expr;

        $token = $this->parser->peek();

        if ($token?->kind === TokenKind::Asc) {
            $last = $this->parser->advance();
            $order = SortOrder::Asc;
        } elseif ($token?->kind === TokenKind::Desc) {
            $last = $this->parser->advance();
            $order = SortOrder::Desc;
        }

        $next = $this->parser->peek();

        if ($next?->kind === TokenKind::Nulls) {
            $this->parser->advance();
            $after = $this->parser->peek();

            if ($after?->kind === TokenKind::First) {
                $last = $this->parser->advance();
                $nulls = SortNulls::First;
            } elseif ($after?->kind === TokenKind::Last) {
                $last = $this->parser->advance();
                $nulls = SortNulls::Last;
            } else {
                throw $this->parser->error(
                    'expected FIRST or LAST after NULL',
                    $after,
                );
            }
        }

        return new SortItem(
            expr: $expr,
            order: $order,
            nulls: $nulls,
            start: $start->start,
            end: $last->end,
        );
    }

    /**
     * LIMIT count [ , count | OFFSET count ].
     *
     * @throws ParseError
     */
    private function parseLimit(): Limit
    {
        $kw = $this->parser->advance();
        $count = $this->parser->expression->parseExpr();
        $offset = null;

        $token = $this->parser->peek();

        if (
            $token?->kind === TokenKind::Comma
            || $token?->kind === TokenKind::Offset
        ) {
            $this->parser->advance();
            $offset = $this->parser->expression->parseExpr();
        }

        return new Limit(
            count: $count,
            offset: $offset,
            start: $kw->start,
            end: ($offset ?? $count)->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function finishSelectItem(
        AbstractExpr $expr,
        int $start,
    ): SelectItem {
        $alias = null;

        if ($this->parser->peek()?->kind === TokenKind::As) {
            $this->parser->advance();
            $alias = $this->parser->parseName();
        } elseif ($this->parser->isName($this->parser->peek())) {
            $alias = $this->parser->parseName();
        }

        return new SelectItem(
            expr: $expr,
            starTable: null,
            alias: $alias,
            start: $start,
            end: ($alias ?? $expr)->end,
        );
    }

    /**
     * @return list<FromTerm>
     *
     * @throws ParseError
     */
    public function parseFrom(): array
    {
        if (!($this->parser->peek()?->kind === TokenKind::From)) {
            return [];
        }

        $this->parser->advance();

        return $this->parseFromTerms();
    }

    /**
     * @return list<FromTerm>
     *
     * @throws ParseError
     */
    private function parseFromTerms(): array
    {
        $terms = [$this->parseFromTerm()];

        $token = $this->parser->peek();
        /** @var JoinType $type */
        $type = JoinType::Inner;
        $on = null;
        $using = [];

        while (
            $token?->kind === TokenKind::Comma
            || $this->parser->isJoinStart($token)
        ) {
            $on = null;
            $using = [];

            if ($token !== null && $token->kind === TokenKind::Comma) {
                $this->parser->advance();
                $type = JoinType::Comma;
                $joinEnd = $token;
            } else {
                [$type, $token, $joinEnd] = $this->parseJoinKw();
            }

            $term = $this->parseFromTerm();
            $jTok = $this->parser->peek();

            if ($jTok?->kind === TokenKind::On) {
                if ($type === JoinType::Natural || $type === JoinType::Cross) {
                    throw $this->parser->error(
                        "{$type->value} join cannot have an ON clause",
                        $jTok,
                    );
                }

                $this->parser->advance();
                $on = $this->parser->expression->parseExpr();
                $joinEnd = $on;
            } elseif ($jTok?->kind === TokenKind::Using) {
                $this->parser->advance();
                $this->parser->expect(TokenKind::LeftParen);

                $using = [];
                $name = $this->parser->parseName();
                $using[] = $name;

                while ($this->parser->peek()?->kind === TokenKind::Comma) {
                    $this->parser->advance();
                    $name = $this->parser->parseName();
                    $using[] = $name;
                }

                $joinEnd = $this->parser->expect(TokenKind::RightParen);
            }

            $join = new Join(
                type: $type,
                on: $on,
                using: $using,
                start: $token->start,
                end: $joinEnd->end,
            );
            $terms[] = new FromTerm(
                source: $term->source,
                alias: $term->alias,
                indexHint: $term->indexHint,
                join: $join,
                start: $term->start,
                end: \max($term->end, $join->end),
            );

            $token = $this->parser->peek();
        }

        return $terms;
    }

    /**
     * Consumes the join keywords up to and including JOIN.
     * The ON/USING clause belongs after the right-hand term and is parsed by the caller.
     *
     * @return array{0: JoinType, 1: Token, 2: Token} type, first token, last token
     *
     * @throws ParseError
     */
    private function parseJoinKw(): array
    {
        $startTok = $this->parser->peek();

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $type = JoinType::Inner;

        $token = $this->parser->peek();

        if ($token?->kind->isJoinKeyword()) {
            $this->parser->advance();

            $type = match ($token->kind) {
                TokenKind::Cross => JoinType::Cross,
                TokenKind::Natural => JoinType::Natural,
                TokenKind::Left => JoinType::Left,
                TokenKind::Right => JoinType::Right,
                TokenKind::Full => JoinType::Full,
                default => JoinType::Inner,
            };

            if ($this->parser->peek()?->kind === TokenKind::Outer) {
                $this->parser->advance();
            }
        }

        $last = $this->parser->expect(TokenKind::Join);

        return [$type, $startTok, $last];
    }

    /**
     * @throws ParseError
     */
    private function parseFromTerm(): FromTerm
    {
        $source = $this->parseFromSource();
        $alias = null;
        $token = $this->parser->peek();

        if ($token?->kind === TokenKind::As) {
            $this->parser->advance();
            $alias = $this->parser->parseName();
        } elseif (
            $this->parser->isName($token) && !$token?->kind->isJoinKeyword()
        ) {
            $alias = $this->parser->parseName();
        }

        $indexHint = $this->parser->createTable->parseIndexHint();

        $end = $source->end;

        if ($alias !== null) {
            $end = $alias->end;
        }

        if ($indexHint !== null) {
            $end = $indexHint->end;
        }

        return new FromTerm(
            source: $source,
            alias: $alias,
            indexHint: $indexHint,
            join: null,
            start: $source->start,
            end: $end,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseFromSource(): FromSource
    {
        $token = $this->parser->peek();

        if ($token?->kind === TokenKind::LeftParen) {
            if ($this->parser->peekAt(1)?->kind === TokenKind::Select) {
                $lp = $this->parser->advance();
                $select = $this->parseSelect();
                $rp = $this->parser->expect(TokenKind::RightParen);

                return new FromSource(
                    name: null,
                    db: null,
                    funcArgs: [],
                    select: $select,
                    parenTerms: [],
                    start: $lp->start,
                    end: $rp->end,
                );
            }

            $lp = $this->parser->advance();
            $terms = $this->parseFromTerms();
            $rp = $this->parser->expect(TokenKind::RightParen);

            return new FromSource(
                name: null,
                db: null,
                funcArgs: [],
                select: null,
                parenTerms: $terms,
                start: $lp->start,
                end: $rp->end,
            );
        }

        $name = $token?->kind->isJoinKeyword()
        && !$this->parser->isJoinStart($token)
            ? $this->parseKeywordName($token)
            : $this->parser->parseName();
        $db = null;

        if (
            $this->parser->peek()?->kind === TokenKind::Dot
            && $this->parser->isName($this->parser->peekAt(1))
        ) {
            $this->parser->advance();
            $db = $name;
            $name = $this->parser->parseName();
        }

        if ($this->parser->peek()?->kind === TokenKind::LeftParen) {
            $this->parser->advance();
            $args = [];

            if (!($this->parser->peek()?->kind === TokenKind::RightParen)) {
                $args[] = $this->parser->expression->parseExpr();

                while ($this->parser->peek()?->kind === TokenKind::Comma) {
                    $this->parser->advance();
                    $args[] = $this->parser->expression->parseExpr();
                }
            }

            $rp = $this->parser->expect(TokenKind::RightParen);

            return new FromSource(
                name: $name,
                db: $db,
                funcArgs: $args,
                select: null,
                parenTerms: [],
                start: ($db ?? $name)->start,
                end: $rp->end,
            );
        }

        return new FromSource(
            name: $name,
            db: $db,
            funcArgs: [],
            select: null,
            parenTerms: [],
            start: ($db ?? $name)->start,
            end: $name->end,
        );
    }
}
