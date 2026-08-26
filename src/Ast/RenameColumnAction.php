<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        return (
            'RENAME COLUMN'
            . "\n"
            . $f->block($this->oldName->render($f))
            . "\nTO\n"
            . $f->block($this->newName->render($f))
        );
    }
}
