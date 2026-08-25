<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class ColumnListBody extends AbstractAstNode implements TableBodyInterface
{
    /**
     * @param list<ColumnDef> $columns
     * @param list<TableConstraintInterface> $constraints
     * @param list<string> $options 'strict' | 'without rowid'
     */
    public function __construct(
        public readonly array $columns,
        public readonly array $constraints,
        public readonly array $options,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
