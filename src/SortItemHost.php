<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SortItem;

/**
 * Receives the expression of one sort item; the ASC/DESC and NULLS
 * suffixes are read after it.
 *
 * @internal
 */
final readonly class SortItemHost implements ExpressionHostInterface
{
    /** @param list<SortItem> $items */
    public function __construct(
        /** Where the finished list goes. */
        public SortListHostInterface $host,
        /** The sort items completed so far. */
        public array $items,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new SortItemComplete(
            $this->host,
            $this->items,
            $this->numbering,
            new SortItem(
                expr: $expr,
                order: null,
                nulls: null,
                start: $expr->start,
                end: $expr->end,
            ),
        );
    }

    /**
     * Begins the next sort item.
     *
     * @param list<SortItem> $items
     */
    public static function begin(
        SortListHostInterface $host,
        array $items,
        ParameterNumbering $numbering,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($numbering),
            new self($host, $items, $numbering),
            $end,
        );
    }
}
