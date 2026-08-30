<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

use Bleksak\SqliteToolkit\Ast\Enum\SortNulls;
use Bleksak\SqliteToolkit\Ast\Enum\SortOrder;

final class SortItem extends AbstractAstNode
{
    public function __construct(
        public AbstractExpr $expr,
        public ?SortOrder $order,
        public ?SortNulls $nulls,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|int|float|AbstractExpr $expr,
        ?SortOrder $order = null,
        ?SortNulls $nulls = null,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            order: $order,
            nulls: $nulls,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part($this->expr, $indent),
                $this->part(
                    $this->order === null
                        ? ''
                        : \strtoupper($this->order->value),
                    $indent,
                ),
                $this->part(
                    $this->nulls === null
                        ? ''
                        : 'NULLS ' . \strtoupper($this->nulls->value),
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
