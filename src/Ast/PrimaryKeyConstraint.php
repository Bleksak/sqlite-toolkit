<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class PrimaryKeyConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        /** DESC (no order = false). */
        public bool $desc,
        public ?ConflictPolicy $onConflict,
        public bool $autoincrement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
