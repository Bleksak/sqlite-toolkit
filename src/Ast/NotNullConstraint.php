<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class NotNullConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public readonly ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
