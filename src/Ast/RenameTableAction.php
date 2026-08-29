<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class RenameTableAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $newName,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|Name $newName): self
    {
        return new self(newName: Coerce::name($newName), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'RENAME TO'
        . "\n"
        . $this->indented($this->newName->toQuery($indent), $indent);
    }
}
