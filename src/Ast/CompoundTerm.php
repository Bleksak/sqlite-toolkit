<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CompoundOp;

final readonly class CompoundTerm extends AbstractAstNode
{
    public function __construct(
        public CompoundOp $op,
        public SelectOpInterface $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
