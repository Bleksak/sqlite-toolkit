<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class AddCheckAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public ?Name $name,
        public AbstractExpr $expr,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
