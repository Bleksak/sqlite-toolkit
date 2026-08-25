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
        parent::__construct($start, $end);
    }
}
