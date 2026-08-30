<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\BinaryExpr;
use Bleksak\SqliteToolkit\Ast\Enum\BinaryOperator;
use Bleksak\SqliteToolkit\Ast\Precedence;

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

        $stack->operands[] = new BinaryExpr(
            op: $this->op,
            left: $left,
            right: $right,
            start: $left->start,
            end: $right->end,
        );
    }
}
