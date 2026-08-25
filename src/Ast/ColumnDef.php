<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ColumnDef extends AbstractAstNode
{
    /**
     * @param list<ColumnConstraintInterface> $constraints
     */
    public function __construct(
        public Name $name,
        public TypeName $type,
        public array $constraints,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
