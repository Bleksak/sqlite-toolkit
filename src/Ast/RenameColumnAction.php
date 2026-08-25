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
}
