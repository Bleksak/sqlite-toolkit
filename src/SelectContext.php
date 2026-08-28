<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\WindowDefn;

/**
 * The clauses of a select accumulated so far. Every state of the
 * select machine carries one and fills in its own clause.
 *
 * The context is mutable and threaded through the states the way the
 * expression stack is: a select is read once, left to right, with
 * nothing to undo. A nested select gets a context of its own, sharing
 * only the parameter numbering, which runs across the whole
 * statement.
 *
 * @internal
 */
final class SelectContext
{
    /** @var list<SelectItem> */
    public array $items = [];

    /** @var list<FromTermContext> */
    public array $fromTerms = [];

    public ?AbstractExpr $where = null;

    /** @var list<AbstractExpr> */
    public array $groupBy = [];

    public ?AbstractExpr $having = null;

    /** @var list<WindowDefn> */
    public array $window = [];

    /** @var list<SortItem> */
    public array $orderBy = [];

    public ?LimitContext $limit = null;

    public Distinct $distinct = Distinct::None;

    /** The compound chain this select is a term of, if any. */
    public ?CompoundContext $compound = null;

    /** @var list<Cte> The common table expressions of a leading WITH. */
    public array $ctes = [];

    /** Whether that WITH was recursive. */
    public bool $recursive = false;

    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering = new ParameterNumbering(),
        /** Where this select goes when it is nested in something. */
        public ?SelectHostInterface $host = null,
    ) {}

    /**
     * Puts an alias on the item just added — the alias is read after
     * the item's expression is already complete.
     */
    public function aliasLastItem(Name $alias): void
    {
        $last = Invariant::present(
            \array_pop($this->items),
            'the select item being aliased',
        );

        $this->items[] = new SelectItem(
            expr: $last->expr,
            starTable: $last->starTable,
            alias: $alias,
            start: $last->start,
            end: $alias->end,
        );
    }
}
