<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class RenameTableAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $newName,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'RENAME TO' . "\n" . $f->block($this->newName->render($f));
    }
}
