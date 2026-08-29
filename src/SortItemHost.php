<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SortItem;

/** @internal */
final readonly class SortItemHost implements ExpressionHostInterface
{
    /** @param list<SortItem> $items */
    public function __construct(
        public SortListHostInterface $host,
        public array $items,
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

    /** @param list<SortItem> $items */
    public static function begin(
        SortListHostInterface $host,
        array $items,
        ParameterNumbering $numbering,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack(
                new self($host, $items, $numbering),
                $numbering,
            ),
            $end,
        );
    }
}
