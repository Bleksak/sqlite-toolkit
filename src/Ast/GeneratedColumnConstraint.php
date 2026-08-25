<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class GeneratedColumnConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public readonly Expr $expr,
        /** true = STORED, false = VIRTUAL. */
        public readonly bool $stored,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
