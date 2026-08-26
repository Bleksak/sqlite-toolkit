<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class DropConstraintAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'DROP CONSTRAINT' . "\n" . $f->block($this->name->render($f));
    }
}
