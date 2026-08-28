<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\QueryBuilder;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Coerce;
use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\CompoundTerm;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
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
use Bleksak\SqliteParser\Ast\WindowDefn;
use Bleksak\SqliteParser\Ast\WindowSpec;
use Bleksak\SqliteParser\Parser;

/**
 * Fluent builder for SELECT statements (including CTEs and compounds).
 *
 * Every slot accepts plain values, Expression objects, raw AST nodes, or
 * string fragments that are parsed by the project's own parser. The
 * builder never interpolates.
 */
final class SelectBuilder
{
    private SelectOpInterface $body;

    /** @var list<Cte> */
    private array $ctes = [];

    private bool $recursive = false;

    /**
     * @param list<string|int|float|AbstractExpr|SelectItem|Expression> $items
     */
    private function __construct(array $items)
    {
        $this->body = SingleSelect::create(
            distinct: false,
            items: self::items($items),
        );
    }

    /**
     * @param array<array-key, mixed> $items
     * @return list<AbstractExpr|SelectItem>
     */
    private static function items(array $items): array
    {
        /** @var list<AbstractExpr|SelectItem> $out */
        $out = \array_map(static function (mixed $v): mixed {
            if ($v instanceof Expression) {
                return $v->expr;
            }
            if ($v === '*') {
                return Star::create();
            }
            return $v;
        }, $items);

        return Coerce::selectItems($out);
    }

    /**
     * @param mixed ...$items expressions, "a.b" fragments, or SelectItem nodes
     */
    public static function create(mixed ...$items): self
    {
        /** @var list<string|int|float|AbstractExpr|SelectItem|Expression> $list */
        $list = $items;

        return new self($list);
    }

    public function distinct(): self
    {
        $this->replace(distinct: true);

        return $this;
    }

    /**
     * @param mixed ...$items
     */
    public function item(mixed ...$items): self
    {
        $single = $this->single();
        $this->replace(items: [...$single->items, ...self::items($items)]);

        return $this;
    }

    public function from(
        string|FromSource|Select $table,
        string|Name|null $alias = null,
    ): self {
        $single = $this->single();
        $this->replace(from: [...$single->from, $this->term($table, $alias)]);

        return $this;
    }

    /**
     * @param list<string|Name>|null $using
     */
    public function join(
        string|FromSource|Select|self $table,
        string|Name|null $alias = null,
        string|AbstractExpr|Expression|null $on = null,
        ?array $using = null,
        JoinType $type = JoinType::Inner,
    ): self {
        $single = $this->single();

        $term = $this->term(
            $table,
            $alias,
            Join::create(
                type: $type,
                on: $on === null ? null : Expression::of($on),
                using: $using === null ? [] : Coerce::names($using),
            ),
        );

        $this->replace(from: [...$single->from, $term]);

        return $this;
    }

    public function where(string|AbstractExpr|Expression $condition): self
    {
        $this->replace(where: Expression::of($condition));

        return $this;
    }

    /**
     * @param mixed ...$expressions
     */
    public function groupBy(mixed ...$expressions): self
    {
        $single = $this->single();

        /** @var list<string|int|float|AbstractExpr> $exprs */
        $exprs = \array_map(static fn(mixed $v): mixed => $v
            instanceof Expression
                ? $v->expr
                : $v, $expressions);

        $this->replace(groupBy: [
            ...$single->groupBy,
            ...Coerce::exprs($exprs),
        ]);

        return $this;
    }

    public function having(string|AbstractExpr|Expression $condition): self
    {
        $this->replace(having: Expression::of($condition));

        return $this;
    }

    public function window(string $name, WindowSpec $spec): self
    {
        $single = $this->single();

        $this->replace(window: [
            ...$single->window,
            WindowDefn::create(name: $name, spec: $spec),
        ]);

        return $this;
    }

    /**
     * @param mixed ...$items expression fragments, strings, or SortItem nodes
     */
    public function orderBy(mixed ...$items): self
    {
        $single = $this->single();

        /** @var list<string|int|float|AbstractExpr|SortItem> $sorted */
        $sorted = \array_map(static fn(mixed $v): mixed => $v
            instanceof Expression
                ? $v->expr
                : $v, $items);

        $this->replace(orderBy: [
            ...$single->orderBy,
            ...Coerce::sortItems($sorted),
        ]);

        return $this;
    }

    public function orderByDesc(string|int|float|AbstractExpr|Expression $expr): self
    {
        return $this->orderBy(SortItem::create(
            expr: $expr instanceof Expression ? $expr->expr : $expr,
            order: SortOrder::Desc,
        ));
    }

    public function limit(
        int|float|string|AbstractExpr|Expression $count,
        int|float|string|AbstractExpr|Expression|null $offset = null,
    ): self {
        $this->replace(limit: Limit::create(
            count: Expression::of($count),
            offset: $offset === null ? null : Expression::of($offset),
        ));

        return $this;
    }

    /**
     * Add a WITH clause entry.
     *
     * @param list<string|Name> $columns
     */
    public function cte(
        string $name,
        Select|self $select,
        array $columns = [],
        CteMaterialized $materialized = CteMaterialized::Any,
        bool $recursive = false,
    ): self {
        $this->ctes[] = Cte::create(
            name: $name,
            materialized: $materialized,
            select: $select instanceof self ? $select->toSelect() : $select,
            columns: Coerce::names($columns),
        );
        $this->recursive = $this->recursive || $recursive;

        return $this;
    }

    public function union(Select|self $select, bool $all = false): self
    {
        return $this->compound(
            $all ? CompoundOp::UnionAll : CompoundOp::Union,
            $select,
        );
    }

    public function unionAll(Select|self $select): self
    {
        return $this->compound(CompoundOp::UnionAll, $select);
    }

    public function except(Select|self $select): self
    {
        return $this->compound(CompoundOp::Except, $select);
    }

    public function intersect(Select|self $select): self
    {
        return $this->compound(CompoundOp::Intersect, $select);
    }

    public function toSelect(): Select
    {
        return Select::create(
            body: $this->body,
            ctes: $this->ctes,
            recursive: $this->recursive,
        );
    }

    public function toQuery(string $indent = '    '): string
    {
        return $this->toSelect()->toQuery($indent);
    }

    /**
     * Build, re-parse, and return a spanned AST. Throws if the built SQL
     * is invalid.
     */
    public function build(): Select
    {
        $ast = new Parser()->parse($this->toQuery())[0] ?? null;

        if (!$ast instanceof Select) {
            throw new \LogicException(
                'Built SQL did not parse back to a SELECT statement',
            );
        }

        return $ast;
    }

    private function compound(CompoundOp $op, Select|self $select): self
    {
        $other = $select instanceof self
            ? $select->toSelect()->body
            : $select->body;

        $body = $this->body instanceof CompoundSelect
            ? CompoundSelect::create(first: $this->body->first, terms: [
                ...$this->body->terms,
                CompoundTerm::create(op: $op, select: $other),
            ])
            : CompoundSelect::create(
                first: $this->body,
                terms: [CompoundTerm::create(op: $op, select: $other)],
            );

        $this->body = $body;

        return $this;
    }

    private function term(
        string|FromSource|Select|self $table,
        string|Name|null $alias,
        ?Join $join = null,
    ): FromTerm {
        return FromTerm::create(
            source: $table instanceof self ? $table->toSelect() : $table,
            alias: $alias,
            join: $join,
        );
    }

    private function single(): SingleSelect
    {
        if (!$this->body instanceof SingleSelect) {
            throw new \LogicException(
                'Cannot modify a compound select; apply the clause before union/except/intersect',
            );
        }

        return $this->body;
    }

    /**
     * Rebuild the single select with the given slot changes.
     *
     * @param list<AbstractExpr|SelectItem>|null $items
     * @param list<FromTerm>|null $from
     * @param list<AbstractExpr>|null $groupBy
     * @param list<WindowDefn>|null $window
     * @param list<SortItem>|null $orderBy
     */
    private function replace(
        ?bool $distinct = null,
        ?array $items = null,
        ?array $from = null,
        ?AbstractExpr $where = null,
        ?array $groupBy = null,
        ?AbstractExpr $having = null,
        ?array $window = null,
        ?array $orderBy = null,
        ?Limit $limit = null,
    ): void {
        $single = $this->single();

        $this->body = SingleSelect::create(
            distinct: $distinct ?? $single->distinct,
            items: $items ?? $single->items,
            from: $from ?? $single->from,
            where: $where ?? $single->where,
            groupBy: $groupBy ?? $single->groupBy,
            having: $having ?? $single->having,
            window: $window ?? $single->window,
            orderBy: $orderBy ?? $single->orderBy,
            limit: $limit ?? $single->limit,
        );
    }
}
