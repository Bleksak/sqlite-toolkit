<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class PrimaryKeyConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        /** DESC (no order = false). */
        public readonly bool $desc,
        public readonly ?ConflictPolicy $onConflict,
        public readonly bool $autoincrement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
