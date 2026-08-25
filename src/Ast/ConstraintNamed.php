<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Named column constraint: `CONSTRAINT nm …`.
 */
final class ConstraintNamed extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public readonly Name $name,
        public readonly ColumnConstraintInterface $constraint,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
