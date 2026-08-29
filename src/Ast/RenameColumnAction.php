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
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|Name $oldName,
        string|Name $newName,
    ): self {
        return new self(
            oldName: Coerce::name($oldName),
            newName: Coerce::name($newName),
            start: 0,
            end: 0,
        );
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
