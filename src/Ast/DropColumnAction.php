<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DropColumnAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $column,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|Name $column): self
    {
        return new self(column: Coerce::name($column), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DROP COLUMN'
        . "\n"
        . $this->indented($this->column->toQuery($indent), $indent);
    }
}
