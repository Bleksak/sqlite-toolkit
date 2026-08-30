<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Enum\UnaryOperator;
use Bleksak\SqliteToolkit\Ast\Precedence;
use Bleksak\SqliteToolkit\Ast\UnaryExpr;

final readonly class PendingUnary implements PendingOperatorInterface
{
    public function __construct(
        public UnaryOperator $op,
        public int $start,
    ) {}

    #[\Override]
    public function precedence(): Precedence
    {
        return $this->op === UnaryOperator::Not
            ? Precedence::Not
            : Precedence::Unary;
    }

    #[\Override]
    public function rightAssociative(): bool
    {
        return true;
    }

    #[\Override]
    public function fold(ExpressionStack $stack): void
    {
        $operand = $stack->popOperand();

        $stack->operands[] = new UnaryExpr(
            op: $this->op,
            operand: $operand,
            start: $this->start,
            end: $operand->end,
        );
    }
}
