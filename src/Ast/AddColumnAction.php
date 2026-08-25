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
        parent::__construct($start, $end);
    }
}
