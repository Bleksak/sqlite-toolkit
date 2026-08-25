<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CheckConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public readonly Expr $expr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
