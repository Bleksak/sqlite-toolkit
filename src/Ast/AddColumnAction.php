<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class AddColumnAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public ColumnDef $column,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(ColumnDef $column): self
    {
        return new self(column: $column, start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'ADD COLUMN'
        . "\n"
        . $this->indented($this->column->toQuery($indent), $indent);
    }
}
