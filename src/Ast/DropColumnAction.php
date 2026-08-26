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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DROP COLUMN'
        . "\n"
        . $this->indented($this->column->toQuery($indent), $indent);
    }
}
