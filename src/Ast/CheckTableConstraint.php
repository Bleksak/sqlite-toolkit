<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CheckTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    public function __construct(
        public readonly Expr $expr,
        public readonly ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
