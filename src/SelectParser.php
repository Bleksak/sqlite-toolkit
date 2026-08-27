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
    public function parseSelect(?Token &$token): Select
    {
        $startTok = $token;

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $ctes = [];
        $recursive = false;

        if ($startTok->kind === TokenKind::With) {
            $token = $this->parser->next();
            [$ctes, $recursive] = $this->parseCtes($token);
        }

        return $this->parseSelectCore($token, $ctes, $recursive, $startTok);
    }

    /**
     * @param list<Cte> $ctes
     */
    public function parseSelectCore(
        ?Token &$token,
        array $ctes,
        bool $recursive,
        Token $startTok,
    ): Select {
        $body = $this->parseSelectOp($token);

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
    public function parseCtes(?Token &$token): array
    {
        $recursive = false;

        if ($token?->kind === TokenKind::Recursive) {
            $token = $this->parser->next();
            $recursive = true;
        }

        $ctes = [$this->parseCte($token)];

        while ($token?->kind === TokenKind::Comma) {
            $token = $this->parser->next();
            $ctes[] = $this->parseCte($token);
        }

        return [$ctes, $recursive];
    }

    /**
     * @throws ParseError
     */
    private function parseCte(?Token &$token): Cte
    {
        $name = $this->parser->parseName($token);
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

        $token = $this->parser->eat(TokenKind::As);

        $materialized = CteMaterialized::Any;

        if (
            $token?->kind === TokenKind::Not
            && $this->parser->peekAt(1)?->kind === TokenKind::Materialized
        ) {
            $token = $this->parser->next();
            $token = $this->parser->next();
            $materialized = CteMaterialized::No;
        } elseif ($token?->kind === TokenKind::Materialized) {
            $token = $this->parser->next();
            $materialized = CteMaterialized::Yes;
        }

        $token = $this->parser->eat(TokenKind::LeftParen);
        $select = $this->parseSelect($token);
        \assert($token instanceof Token);

        $rp = $token->end;
        $token = $this->parser->eat(TokenKind::RightParen);

        return new Cte(
            name: $name,
            columns: $columns,
            materialized: $materialized,
            select: $select,
            start: $name->start,
            end: $rp,
        );
    }

    /**
     * @throws ParseError
     */
    private function parseSelectOp(?Token &$token): SelectOpInterface
    {
        if ($token?->kind === TokenKind::Select) {
            $first = $this->parseSingleSelect($token);
        } elseif ($token?->kind === TokenKind::Values) {
            $first = $this->parseValues($token);
        } else {
            throw $this->parser->error('expected SELECT or VALUES');
        }

        $terms = [];
        $next = $token;

        while (
            $next?->kind === TokenKind::Union
            || $next?->kind === TokenKind::Except
            || $next?->kind === TokenKind::Intersect
        ) {
            \assert($token instanceof Token);
            $opTok = $token;
            $token = $this->parser->next();

            if (
                $opTok->kind === TokenKind::Union
                && $token?->kind === TokenKind::All
            ) {
                $token = $this->parser->next();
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

            if ($token?->kind === TokenKind::Select) {
                $select = $this->parseSingleSelect($token);
            } elseif ($token?->kind === TokenKind::Values) {
                $select = $this->parseValues($token);
            } else {
                throw $this->parser->error('expected SELECT or VALUES');
            }

            $terms[] = new CompoundTerm(
                op: $op,
                select: $select,
                start: $opTok->start,
                end: $select->end,
            );

            $next = $token;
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
    private function parseSingleSelect(?Token &$token): SingleSelect
    {
        \assert($token instanceof Token);

        $keyword = $token->start;
        $token = $this->parser->eat(TokenKind::Select);

        $distinct = Distinct::None;

        if ($token?->kind === TokenKind::Distinct) {
            $token = $this->parser->next();
            $distinct = Distinct::Distinct;
        } elseif ($token?->kind === TokenKind::All) {
            $token = $this->parser->next();
            $distinct = Distinct::All;
        }

        $items = $this->parseSelectItems($token);
        $from = $this->parseFrom($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $token = $this->parser->next();
            $where = $this->parser->expression->parseExpr($token);
        }

        $groupBy = [];
        $having = null;

        if ($token?->kind === TokenKind::Group) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::By);
            $groupBy[] = $this->parser->expression->parseExpr($token);

            while ($token?->kind === TokenKind::Comma) {
                $token = $this->parser->next();
                $groupBy[] = $this->parser->expression->parseExpr($token);
            }

            if ($token?->kind === TokenKind::Having) {
                $token = $this->parser->next();
                $having = $this->parser->expression->parseExpr($token);
            }
        }

        $window = [];

        if ($token?->kind === TokenKind::Window) {
            $token = $this->parser->next();
            $wName = $this->parser->parseName($token);
            $token = $this->parser->eat(TokenKind::As);
            $wSpec = $this->parser->window->parseWindowSpec($token);

            $window[] = new WindowDefn(
                name: $wName,
                spec: $wSpec,
                start: $wName->start,
                end: $wSpec->end,
            );

            while ($token?->kind === TokenKind::Comma) {
                $token = $this->parser->next();
                $wName = $this->parser->parseName($token);
                $token = $this->parser->eat(TokenKind::As);
                $wSpec = $this->parser->window->parseWindowSpec($token);

                $window[] = new WindowDefn(
                    name: $wName,
                    spec: $wSpec,
                    start: $wName->start,
                    end: $wSpec->end,
                );
            }
        }

        $orderBy = [];

        if ($token?->kind === TokenKind::Order) {
            $token = $this->parser->next();
            $token = $this->parser->eat(TokenKind::By);
            $orderBy = $this->parseSortItems($token);
        }

        $limit = null;

        if ($token?->kind === TokenKind::Limit) {
            $limit = $this->parseLimit($token);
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
            start: $keyword,
            end: $end,
        );
    }

    /**
     * Parses a keyword token that is used as a plain identifier.
     */
    private function parseKeywordName(?Token &$token): Name
    {
        \assert($token instanceof Token);
        $consumed = $token;
        $token = $this->parser->next();

        return new Name(
            text: $consumed->text,
            quoted: false,
            start: $consumed->start,
            end: $consumed->end,
        );
    }

    /**
     * @return array{0: list<AbstractExpr>, 1: Token}
     *
     * @throws ParseError
     */
    private function parseValueRow(?Token &$token): array
    {
        $token = $this->parser->eat(TokenKind::LeftParen);
        $row = [];

        if ($token === null || $token->kind !== TokenKind::RightParen) {
            $row[] = $this->parser->expression->parseExpr($token);

            while ($token?->kind === TokenKind::Comma) {
                $token = $this->parser->next();
                $row[] = $this->parser->expression->parseExpr($token);
            }
        }

        \assert($token instanceof Token);

        $rp = $token;
        $token = $this->parser->eat(TokenKind::RightParen);

        return [$row, $rp];
    }

    /**
     * @throws ParseError
     */
    public function parseValues(?Token &$token): Values
    {
        \assert($token instanceof Token);

        $keyword = $token->start;
        $token = $this->parser->eat(TokenKind::Values);
        $rows = [];
        [$row, $rp] = $this->parseValueRow($token);
        $rows[] = $row;
        $end = $rp->end;

        while ($token?->kind === TokenKind::Comma) {
            $token = $this->parser->next();
            [$row, $rp] = $this->parseValueRow($token);
            $rows[] = $row;
            $end = $rp->end;
        }

        return new Values(rows: $rows, start: $keyword, end: $end);
    }

    /**
     * @return list<SelectItem>
     */
    public function parseSelectItems(?Token &$token): array
    {
        $items = [$this->parseSelectItem($token)];

        while ($token?->kind === TokenKind::Comma) {
            $token = $this->parser->next();
            $items[] = $this->parseSelectItem($token);
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSelectItem(?Token &$token): SelectItem
    {
        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token->kind === TokenKind::Star) {
            \assert($token instanceof Token);
            $consumed = $token->end;
            $token = $this->parser->next();

            return new SelectItem(
                expr: new Star(start: $start, end: $consumed),
                starTable: null,
                alias: null,
                start: $start,
                end: $consumed,
            );
        }

        if (
            $this->parser->isName($token)
            && $this->parser->peekAt(1)?->kind === TokenKind::Dot
            && $this->parser->peekAt(2)?->kind === TokenKind::Star
        ) {
            $name = $this->parser->parseName($token);
            $token = $this->parser->next();
            \assert($token instanceof Token);
            $star = $token->end;
            $token = $this->parser->next();

            return new SelectItem(
                expr: null,
                starTable: $name,
                alias: null,
                start: $start,
                end: $star,
            );
        }

        $expr = $this->parser->expression->parseExpr($token);

        return $this->finishSelectItem($token, $expr, $start);
    }

    /**
     * @return list<SortItem>
     *
     * @throws ParseError
     */
    public function parseSortItems(?Token &$token): array
    {
        $items = [$this->parseSortItem($token)];

        while ($token?->kind === TokenKind::Comma) {
            $token = $this->parser->next();
            $items[] = $this->parseSortItem($token);
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSortItem(?Token &$token): SortItem
    {
        $start = $token;

        if ($start === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $expr = $this->parser->expression->parseExpr($token);
        $order = null;
        $nulls = null;
        $last = $expr;

        if ($token?->kind === TokenKind::Asc) {
            \assert($token instanceof Token);
            $last = $token;
            $token = $this->parser->next();
            $order = SortOrder::Asc;
        } elseif ($token?->kind === TokenKind::Desc) {
            \assert($token instanceof Token);
            $last = $token;
            $token = $this->parser->next();
            $order = SortOrder::Desc;
        }

        $next = $token;

        if ($next?->kind === TokenKind::Nulls) {
            $token = $this->parser->next();
            $after = $token;

            if ($after?->kind === TokenKind::First) {
                \assert($token instanceof Token);
                $last = $token;
                $token = $this->parser->next();
                $nulls = SortNulls::First;
            } elseif ($after?->kind === TokenKind::Last) {
                \assert($token instanceof Token);
                $last = $token;
                $token = $this->parser->next();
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
    private function parseLimit(?Token &$token): Limit
    {
        \assert($token instanceof Token);
        $kw = $token->start;
        $token = $this->parser->next();
        $count = $this->parser->expression->parseExpr($token);
        $offset = null;

        if (
            $token?->kind === TokenKind::Comma
            || $token?->kind === TokenKind::Offset
        ) {
            $token = $this->parser->next();
            $offset = $this->parser->expression->parseExpr($token);
        }

        return new Limit(
            count: $count,
            offset: $offset,
            start: $kw,
            end: ($offset ?? $count)->end,
        );
    }

    /**
     * @throws ParseError
     */
    private function finishSelectItem(
        ?Token &$token,
        AbstractExpr $expr,
        int $start,
    ): SelectItem {
        $alias = null;

        if ($token?->kind === TokenKind::As) {
            $token = $this->parser->next();
            $alias = $this->parser->parseName($token);
        } elseif ($this->parser->isName($token)) {
            $alias = $this->parser->parseName($token);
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
    public function parseFrom(?Token &$token): array
    {
        if (!($token?->kind === TokenKind::From)) {
            return [];
        }

        $token = $this->parser->next();

        return $this->parseFromTerms($token);
    }

    /**
     * @return list<FromTerm>
     *
     * @throws ParseError
     */
    private function parseFromTerms(?Token &$token): array
    {
        $terms = [$this->parseFromTerm($token)];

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
                \assert($token instanceof Token);
                $consumed = $token;
                $token = $this->parser->next();
                $type = JoinType::Comma;
                $joinEnd = $consumed;
            } else {
                [$type, $consumed, $joinEnd] = $this->parseJoinKw($token);
            }

            $term = $this->parseFromTerm($token);
            $jTok = $token;

            if ($jTok?->kind === TokenKind::On) {
                if ($type === JoinType::Natural || $type === JoinType::Cross) {
                    throw $this->parser->error(
                        "{$type->value} join cannot have an ON clause",
                        $jTok,
                    );
                }

                \assert($token instanceof Token);
                $consumed = $token;
                $token = $this->parser->next();
                $on = $this->parser->expression->parseExpr($token);
                $joinEnd = $on;
            } elseif ($jTok?->kind === TokenKind::Using) {
                \assert($token instanceof Token);
                $consumed = $token;
                $token = $this->parser->next();
                $token = $this->parser->eat(TokenKind::LeftParen);

                $using = [];
                $name = $this->parser->parseName($token);
                $using[] = $name;

                while ($token?->kind === TokenKind::Comma) {
                    \assert($token instanceof Token);
                    $consumed = $token;
                    $token = $this->parser->next();
                    $name = $this->parser->parseName($token);
                    $using[] = $name;
                }

                \assert($token instanceof Token);

                $joinEnd = $token;
                $token = $this->parser->eat(TokenKind::RightParen);
            }

            $join = new Join(
                type: $type,
                on: $on,
                using: $using,
                start: $consumed->start,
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
    private function parseJoinKw(?Token &$token): array
    {
        $startTok = $token;

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $type = JoinType::Inner;

        if ($token?->kind->isJoinKeyword()) {
            \assert($token instanceof Token);
            $consumed = $token->kind;
            $token = $this->parser->next();

            $type = match ($consumed) {
                TokenKind::Cross => JoinType::Cross,
                TokenKind::Natural => JoinType::Natural,
                TokenKind::Left => JoinType::Left,
                TokenKind::Right => JoinType::Right,
                TokenKind::Full => JoinType::Full,
                default => JoinType::Inner,
            };

            if ($token?->kind === TokenKind::Outer) {
                $token = $this->parser->next();
            }
        }

        \assert($token instanceof Token);

        $last = $token;
        $token = $this->parser->eat(TokenKind::Join);

        return [$type, $startTok, $last];
    }

    /**
     * @throws ParseError
     */
    private function parseFromTerm(?Token &$token): FromTerm
    {
        $source = $this->parseFromSource($token);
        $alias = null;

        if ($token?->kind === TokenKind::As) {
            $token = $this->parser->next();
            $alias = $this->parser->parseName($token);
        } elseif (
            $this->parser->isName($token) && !$token?->kind->isJoinKeyword()
        ) {
            $alias = $this->parser->parseName($token);
        }

        $indexHint = $this->parser->createTable->parseIndexHint($token);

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
    private function parseFromSource(?Token &$token): FromSource
    {
        if ($token?->kind === TokenKind::LeftParen) {
            if ($this->parser->peekAt(1)?->kind === TokenKind::Select) {
                \assert($token instanceof Token);
                $lp = $token->start;
                $token = $this->parser->next();
                $select = $this->parseSelect($token);
                \assert($token instanceof Token);

                $rp = $token->end;
                $token = $this->parser->eat(TokenKind::RightParen);

                return new FromSource(
                    name: null,
                    db: null,
                    funcArgs: [],
                    select: $select,
                    parenTerms: [],
                    start: $lp,
                    end: $rp,
                );
            }

            \assert($token instanceof Token);
            $lp = $token->start;
            $token = $this->parser->next();
            $terms = $this->parseFromTerms($token);
            \assert($token instanceof Token);

            $rp = $token->end;
            $token = $this->parser->eat(TokenKind::RightParen);

            return new FromSource(
                name: null,
                db: null,
                funcArgs: [],
                select: null,
                parenTerms: $terms,
                start: $lp,
                end: $rp,
            );
        }

        $name = $token?->kind->isJoinKeyword()
        && !$this->parser->isJoinStart($token)
            ? $this->parseKeywordName($token)
            : $this->parser->parseName($token);
        $db = null;

        if (
            $token?->kind === TokenKind::Dot
            && $this->parser->isName($this->parser->peekAt(1))
        ) {
            $token = $this->parser->next();
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        if ($this->parser->peekAt(0)?->kind === TokenKind::LeftParen) {
            $token = $this->parser->next();
            $args = [];

            if ($token === null || $token->kind !== TokenKind::RightParen) {
                $args[] = $this->parser->expression->parseExpr($token);

                while ($token?->kind === TokenKind::Comma) {
                    $token = $this->parser->next();
                    $args[] = $this->parser->expression->parseExpr($token);
                }
            }

            \assert($token instanceof Token);

            $rp = $token->end;
            $token = $this->parser->eat(TokenKind::RightParen);

            return new FromSource(
                name: $name,
                db: $db,
                funcArgs: $args,
                select: null,
                parenTerms: [],
                start: ($db ?? $name)->start,
                end: $rp,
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
