<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;

final readonly class SortItem extends AbstractAstNode
{
    public function __construct(
        public AbstractExpr $expr,
        public ?SortOrder $order,
        public ?SortNulls $nulls,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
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
