<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ColumnListBody extends AbstractAstNode implements
    TableBodyInterface
{
    /**
     * @param list<ColumnDef> $columns
     * @param list<TableConstraintInterface> $constraints
     * @param list<string> $options 'strict' | 'without rowid'
     */
    public function __construct(
        public array $columns,
        public array $constraints,
        public array $options,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
