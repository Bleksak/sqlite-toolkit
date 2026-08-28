<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\BinaryExpr;
use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\Ast\Precedence;

/**
 * A plain binary operator awaiting its right operand. Every binary
 * level of the grammar is left-associative.
 *
 * @internal
 */
final readonly class PendingBinary implements PendingOperatorInterface
{
    public function __construct(
        public BinaryOperator $op,
        private Precedence $precedence,
    ) {}

    #[\Override]
    public function precedence(): Precedence
    {
        return $this->precedence;
    }

    #[\Override]
    public function rightAssociative(): bool
    {
        return false;
    }

    #[\Override]
    public function fold(ExpressionStack $stack): void
    {
        $right = $stack->popOperand();
        $left = $stack->popOperand();

        $stack->pushOperand(new BinaryExpr(
            op: $this->op,
            left: $left,
            right: $right,
            start: $left->start,
            end: $right->end,
        ));
    }
}
