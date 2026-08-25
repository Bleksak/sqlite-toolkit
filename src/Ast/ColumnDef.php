<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class ColumnDef extends AbstractAstNode
{
    /**
     * @param list<ColumnConstraintInterface> $constraints
     */
    public function __construct(
        public readonly Name $name,
        public readonly TypeName $type,
        public readonly array $constraints,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
