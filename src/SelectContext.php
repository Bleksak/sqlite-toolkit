<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SelectItem;

/**
 * The clauses of a select accumulated so far. Every state of the
 * select machine carries one; each clause returns a copy with its
 * own part filled in.
 *
 * The parameter numbering is shared rather than copied: bound
 * parameters are numbered across the whole statement, in the order
 * they are read.
 *
 * @internal
 */
final readonly class SelectContext
{
    /**
     * @param list<SelectItem> $items
     * @param list<FromTermContext> $fromTerms
     */
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** The ALL/DISTINCT modifier. */
        public Distinct $distinct = Distinct::None,
        /** The select-list items completed so far. */
        public array $items = [],
        /** The from-terms of the FROM clause. */
        public array $fromTerms = [],
        /** The WHERE expression. */
        public ?AbstractExpr $where = null,
        /** The LIMIT clause. */
        public ?LimitContext $limit = null,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering = new ParameterNumbering(),
        /** Where this select goes when it is nested in something. */
        public ?SelectHostInterface $host = null,
    ) {}

    public function withDistinct(Distinct $distinct): self
    {
        return new self(
            $this->start,
            $distinct,
            $this->items,
            $this->fromTerms,
            $this->where,
            $this->limit,
            $this->numbering,
            $this->host,
        );
    }

    public function withItem(SelectItem $item): self
    {
        return new self(
            $this->start,
            $this->distinct,
            [...$this->items, $item],
            $this->fromTerms,
            $this->where,
            $this->limit,
            $this->numbering,
            $this->host,
        );
    }

    /**
     * The context with an alias put on the item just added — the
     * alias is read after the item's expression is already complete.
     */
    public function withAliasedLastItem(Name $alias): self
    {
        $items = $this->items;
        $last = \array_pop($items);
        \assert($last !== null);

        $items[] = new SelectItem(
            expr: $last->expr,
            starTable: $last->starTable,
            alias: $alias,
            start: $last->start,
            end: $alias->end,
        );

        return new self(
            $this->start,
            $this->distinct,
            $items,
            $this->fromTerms,
            $this->where,
            $this->limit,
            $this->numbering,
            $this->host,
        );
    }

    /** @param list<FromTermContext> $fromTerms */
    public function withFromTerms(array $fromTerms): self
    {
        return new self(
            $this->start,
            $this->distinct,
            $this->items,
            $fromTerms,
            $this->where,
            $this->limit,
            $this->numbering,
            $this->host,
        );
    }

    public function withWhere(AbstractExpr $where): self
    {
        return new self(
            $this->start,
            $this->distinct,
            $this->items,
            $this->fromTerms,
            $where,
            $this->limit,
            $this->numbering,
            $this->host,
        );
    }

    public function withLimit(LimitContext $limit): self
    {
        return new self(
            $this->start,
            $this->distinct,
            $this->items,
            $this->fromTerms,
            $this->where,
            $limit,
            $this->numbering,
            $this->host,
        );
    }
}
