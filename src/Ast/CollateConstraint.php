<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CollateConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public readonly Name $collation,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
