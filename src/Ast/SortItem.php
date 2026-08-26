<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;
use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            $this->expr,
            $this->order === null ? '' : \strtoupper($this->order->value),
            $this->nulls === null
                ? ''
                : 'NULLS ' . \strtoupper($this->nulls->value),
        );
    }
}
