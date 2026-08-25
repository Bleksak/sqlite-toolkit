<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CheckTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    public function __construct(
        public AbstractExpr $expr,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
