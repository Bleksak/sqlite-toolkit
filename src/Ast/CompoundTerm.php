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
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        CompoundOp $op,
        SelectOpInterface $select,
    ): self {
        return new self(op: $op, select: $select, start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->select->toQuery($indent);
    }
}
