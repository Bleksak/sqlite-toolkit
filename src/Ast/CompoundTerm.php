<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CompoundTerm extends AstNode
{
    public function __construct(
        public readonly CompoundOp $op,
        public readonly SelectOp $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
