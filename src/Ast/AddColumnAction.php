<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class AddColumnAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public ColumnDef $column,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'ADD COLUMN' . "\n" . $f->block($this->column->render($f));
    }
}
