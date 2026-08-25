<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\SortNulls;
use Bleksak\SqliteParser\Ast\Enum\SortOrder;

final class SortItem extends AbstractAstNode
{
    public function __construct(
        public readonly Expr $expr,
        public readonly ?SortOrder $order,
        public readonly ?SortNulls $nulls,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
