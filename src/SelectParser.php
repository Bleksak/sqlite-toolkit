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
    public function parseSelect(#[\SensitiveParameter] ?Token &$token): Select
    {
        $startTok = $token;

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $ctes = [];
        $recursive = false;

        if ($startTok->kind === TokenKind::With) {
            $this->parser->next($token);
            [$ctes, $recursive] = $this->parseCtes($token);
        }

        return $this->parseSelectCore($token, $ctes, $recursive, $startTok);
    }

    /**
     * @param list<Cte> $ctes
     */
    public function parseSelectCore(
        #[\SensitiveParameter]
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
    public function parseCtes(#[\SensitiveParameter] ?Token &$token): array
    {
        $recursive = false;

        if ($token?->kind === TokenKind::Recursive) {
            $this->parser->next($token);
            $recursive = true;
        }

        $ctes = [$this->parseCte($token)];

        while ($token?->kind === TokenKind::Comma) {
            $this->parser->next($token);
            $ctes[] = $this->parseCte($token);
        }

        return [$ctes, $recursive];
    }

    /**
     * @throws ParseError
     */
    private function parseCte(#[\SensitiveParameter] ?Token &$token): Cte
    {
        $name = $this->parser->parseName($token);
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

        $this->parser->eat($token, TokenKind::As);

        $materialized = CteMaterialized::Any;

        if (
            $token?->kind === TokenKind::Not
            && $this->parser->peekAt(1)?->kind === TokenKind::Materialized
        ) {
            $this->parser->next($token);
            $consumed = $this->parser->next($token);
            $materialized = CteMaterialized::No;
        } elseif ($token?->kind === TokenKind::Materialized) {
            $this->parser->next($token);
            $materialized = CteMaterialized::Yes;
        }

        $this->parser->eat($token, TokenKind::LeftParen);
        $select = $this->parseSelect($token);
        $rp = $this->parser->eat($token, TokenKind::RightParen);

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
    private function parseSelectOp(
        #[\SensitiveParameter]
        ?Token &$token,
    ): SelectOpInterface {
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
            $opTok = $this->parser->next($token);

            if (
                $opTok->kind === TokenKind::Union
                && $token?->kind === TokenKind::All
            ) {
                $this->parser->next($token);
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
    private function parseSingleSelect(
        #[\SensitiveParameter]
        ?Token &$token,
    ): SingleSelect {
        $keyword = $this->parser->eat($token, TokenKind::Select);

        $distinct = Distinct::None;

        if ($token?->kind === TokenKind::Distinct) {
            $this->parser->next($token);
            $distinct = Distinct::Distinct;
        } elseif ($token?->kind === TokenKind::All) {
            $this->parser->next($token);
            $distinct = Distinct::All;
        }

        $items = $this->parseSelectItems($token);
        $from = $this->parseFrom($token);
        $where = null;

        if ($token?->kind === TokenKind::Where) {
            $this->parser->next($token);
            $where = $this->parser->expression->parseExpr($token);
        }

        $groupBy = [];
        $having = null;

        if ($token?->kind === TokenKind::Group) {
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::By);
            $groupBy[] = $this->parser->expression->parseExpr($token);

            while ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                $groupBy[] = $this->parser->expression->parseExpr($token);
            }

            if ($token?->kind === TokenKind::Having) {
                $this->parser->next($token);
                $having = $this->parser->expression->parseExpr($token);
            }
        }

        $window = [];

        if ($token?->kind === TokenKind::Window) {
            $this->parser->next($token);
            $wName = $this->parser->parseName($token);
            $this->parser->eat($token, TokenKind::As);
            $wSpec = $this->parser->window->parseWindowSpec($token);

            $window[] = new WindowDefn(
                name: $wName,
                spec: $wSpec,
                start: $wName->start,
                end: $wSpec->end,
            );

            while ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                $wName = $this->parser->parseName($token);
                $this->parser->eat($token, TokenKind::As);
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
            $this->parser->next($token);
            $this->parser->eat($token, TokenKind::By);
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
            start: $keyword->start,
            end: $end,
        );
    }

    /**
     * Parses a keyword token that is used as a plain identifier.
     */
    private function parseKeywordName(
        #[\SensitiveParameter]
        ?Token &$token,
    ): Name {
        $consumed = $this->parser->next($token);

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
    private function parseValueRow(#[\SensitiveParameter] ?Token &$token): array
    {
        $this->parser->eat($token, TokenKind::LeftParen);
        $row = [];

        if ($token === null || $token->kind !== TokenKind::RightParen) {
            $row[] = $this->parser->expression->parseExpr($token);

            while ($token?->kind === TokenKind::Comma) {
                $this->parser->next($token);
                $row[] = $this->parser->expression->parseExpr($token);
            }
        }

        $rp = $this->parser->eat($token, TokenKind::RightParen);

        return [$row, $rp];
    }

    /**
     * @throws ParseError
     */
    public function parseValues(#[\SensitiveParameter] ?Token &$token): Values
    {
        $keyword = $this->parser->eat($token, TokenKind::Values);
        $rows = [];
        [$row, $rp] = $this->parseValueRow($token);
        $rows[] = $row;
        $end = $rp->end;

        while ($token?->kind === TokenKind::Comma) {
            $this->parser->next($token);
            [$row, $rp] = $this->parseValueRow($token);
            $rows[] = $row;
            $end = $rp->end;
        }

        return new Values(rows: $rows, start: $keyword->start, end: $end);
    }

    /**
     * @return list<SelectItem>
     */
    public function parseSelectItems(
        #[\SensitiveParameter]
        ?Token &$token,
    ): array {
        $items = [$this->parseSelectItem($token)];

        while ($token?->kind === TokenKind::Comma) {
            $this->parser->next($token);
            $items[] = $this->parseSelectItem($token);
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSelectItem(
        #[\SensitiveParameter]
        ?Token &$token,
    ): SelectItem {
        if ($token === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $start = $token->start;

        if ($token->kind === TokenKind::Star) {
            $consumed = $this->parser->next($token);

            return new SelectItem(
                expr: new Star(start: $start, end: $consumed->end),
                starTable: null,
                alias: null,
                start: $start,
                end: $consumed->end,
            );
        }

        if (
            $this->parser->isName($token)
            && $this->parser->peekAt(1)?->kind === TokenKind::Dot
            && $this->parser->peekAt(2)?->kind === TokenKind::Star
        ) {
            $name = $this->parser->parseName($token);
            $this->parser->next($token);
            $star = $this->parser->next($token);

            return new SelectItem(
                expr: null,
                starTable: $name,
                alias: null,
                start: $start,
                end: $star->end,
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
    public function parseSortItems(#[\SensitiveParameter] ?Token &$token): array
    {
        $items = [$this->parseSortItem($token)];

        while ($token?->kind === TokenKind::Comma) {
            $this->parser->next($token);
            $items[] = $this->parseSortItem($token);
        }

        return $items;
    }

    /**
     * @throws ParseError
     */
    private function parseSortItem(
        #[\SensitiveParameter]
        ?Token &$token,
    ): SortItem {
        $start = $token;

        if ($start === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $expr = $this->parser->expression->parseExpr($token);
        $order = null;
        $nulls = null;
        $last = $expr;

        if ($token?->kind === TokenKind::Asc) {
            $last = $this->parser->next($token);
            $order = SortOrder::Asc;
        } elseif ($token?->kind === TokenKind::Desc) {
            $last = $this->parser->next($token);
            $order = SortOrder::Desc;
        }

        $next = $token;

        if ($next?->kind === TokenKind::Nulls) {
            $this->parser->next($token);
            $after = $token;

            if ($after?->kind === TokenKind::First) {
                $last = $this->parser->next($token);
                $nulls = SortNulls::First;
            } elseif ($after?->kind === TokenKind::Last) {
                $last = $this->parser->next($token);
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
    private function parseLimit(#[\SensitiveParameter] ?Token &$token): Limit
    {
        $kw = $this->parser->next($token);
        $count = $this->parser->expression->parseExpr($token);
        $offset = null;

        if (
            $token?->kind === TokenKind::Comma
            || $token?->kind === TokenKind::Offset
        ) {
            $this->parser->next($token);
            $offset = $this->parser->expression->parseExpr($token);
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
        #[\SensitiveParameter]
        ?Token &$token,
        AbstractExpr $expr,
        int $start,
    ): SelectItem {
        $alias = null;

        if ($token?->kind === TokenKind::As) {
            $this->parser->next($token);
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
    public function parseFrom(#[\SensitiveParameter] ?Token &$token): array
    {
        if (!($token?->kind === TokenKind::From)) {
            return [];
        }

        $this->parser->next($token);

        return $this->parseFromTerms($token);
    }

    /**
     * @return list<FromTerm>
     *
     * @throws ParseError
     */
    private function parseFromTerms(
        #[\SensitiveParameter]
        ?Token &$token,
    ): array {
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
                $consumed = $this->parser->next($token);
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

                $consumed = $this->parser->next($token);
                $on = $this->parser->expression->parseExpr($token);
                $joinEnd = $on;
            } elseif ($jTok?->kind === TokenKind::Using) {
                $consumed = $this->parser->next($token);
                $this->parser->eat($token, TokenKind::LeftParen);

                $using = [];
                $name = $this->parser->parseName($token);
                $using[] = $name;

                while ($token?->kind === TokenKind::Comma) {
                    $consumed = $this->parser->next($token);
                    $name = $this->parser->parseName($token);
                    $using[] = $name;
                }

                $joinEnd = $this->parser->eat($token, TokenKind::RightParen);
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
    private function parseJoinKw(#[\SensitiveParameter] ?Token &$token): array
    {
        $startTok = $token;

        if ($startTok === null) {
            throw $this->parser->error('unexpected end of input');
        }

        $type = JoinType::Inner;

        if ($token?->kind->isJoinKeyword()) {
            $consumed = $this->parser->next($token);

            $type = match ($consumed->kind) {
                TokenKind::Cross => JoinType::Cross,
                TokenKind::Natural => JoinType::Natural,
                TokenKind::Left => JoinType::Left,
                TokenKind::Right => JoinType::Right,
                TokenKind::Full => JoinType::Full,
                default => JoinType::Inner,
            };

            if ($token?->kind === TokenKind::Outer) {
                $this->parser->next($token);
            }
        }

        $last = $this->parser->eat($token, TokenKind::Join);

        return [$type, $startTok, $last];
    }

    /**
     * @throws ParseError
     */
    private function parseFromTerm(
        #[\SensitiveParameter]
        ?Token &$token,
    ): FromTerm {
        $source = $this->parseFromSource($token);
        $alias = null;

        if ($token?->kind === TokenKind::As) {
            $this->parser->next($token);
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
    private function parseFromSource(
        #[\SensitiveParameter]
        ?Token &$token,
    ): FromSource {
        if ($token?->kind === TokenKind::LeftParen) {
            if ($this->parser->peekAt(1)?->kind === TokenKind::Select) {
                $lp = $this->parser->next($token);
                $select = $this->parseSelect($token);
                $rp = $this->parser->eat($token, TokenKind::RightParen);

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

            $lp = $this->parser->next($token);
            $terms = $this->parseFromTerms($token);
            $rp = $this->parser->eat($token, TokenKind::RightParen);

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
            : $this->parser->parseName($token);
        $db = null;

        if (
            $token?->kind === TokenKind::Dot
            && $this->parser->isName($this->parser->peekAt(1))
        ) {
            $this->parser->next($token);
            $db = $name;
            $name = $this->parser->parseName($token);
        }

        if ($this->parser->peekAt(0)?->kind === TokenKind::LeftParen) {
            $this->parser->next($token);
            $args = [];

            if ($token === null || $token->kind !== TokenKind::RightParen) {
                $args[] = $this->parser->expression->parseExpr($token);

                while ($token?->kind === TokenKind::Comma) {
                    $this->parser->next($token);
                    $args[] = $this->parser->expression->parseExpr($token);
                }
            }

            $rp = $this->parser->eat($token, TokenKind::RightParen);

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
