<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Cte;
use Bleksak\SqliteToolkit\Ast\Enum\Distinct;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SelectItem;
use Bleksak\SqliteToolkit\Ast\SortItem;
use Bleksak\SqliteToolkit\Ast\WindowDefn;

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

    public ?CompoundContext $compound = null;

    /** @var list<Cte> The common table expressions of a leading WITH. */
    public array $ctes = [];

    public bool $recursive = false;

    public function __construct(
        public int $start,
        public ParameterNumbering $numbering = new ParameterNumbering(),
        public ?SelectHostInterface $host = null,
    ) {}

    public function aliasLastItem(Name $alias): void
    {
        $last = $this->items[\count($this->items) - 1];

        \array_pop($this->items);

        $this->items[] = new SelectItem(
            expr: $last->expr,
            starTable: $last->starTable,
            alias: $alias,
            start: $last->start,
            end: $alias->end,
        );
    }
}
