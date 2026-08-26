<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class RenameColumnAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $oldName,
        public Name $newName,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return (
            'RENAME COLUMN'
            . "\n"
            . $this->indented($this->oldName->toQuery($indent), $indent)
            . "\nTO\n"
            . $this->indented($this->newName->toQuery($indent), $indent)
        );
    }
}
