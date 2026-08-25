<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * DEFAULT constraint. A bare word became a StringLiteral (true/false
 * became IntegerLiteral 1/0).
 */
final readonly class DefaultConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public AbstractExpr $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
