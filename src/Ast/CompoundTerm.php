<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CompoundTerm extends AstNode
{
    // 'union' | 'union all' | 'except' | 'intersect'
    public function __construct(
        public readonly string $op,
        public readonly SelectOp $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
