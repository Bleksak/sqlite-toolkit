<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\Ast\Precedence;
use Bleksak\SqliteParser\Ast\UnaryExpr;

/**
 * A prefix operator awaiting its operand. NOT binds at its own level;
 * "~", unary "-" and unary "+" bind tightest. All are
 * right-associative.
 *
 * @internal
 */
final readonly class PendingUnary implements PendingOperatorInterface
{
    public function __construct(
        public UnaryOperator $op,
        /** Offset of the operator token. */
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

        $stack->pushOperand(new UnaryExpr(
            op: $this->op,
            operand: $operand,
            start: $this->start,
            end: $operand->end,
        ));
    }
}
