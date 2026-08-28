<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Ast\LikeExpr;
use Bleksak\SqliteParser\Ast\Precedence;

/**
 * A LIKE / GLOB / REGEXP / MATCH operator, optionally negated,
 * awaiting its right operand. An ESCAPE operand may follow the
 * right one.
 *
 * @internal
 */
final readonly class PendingLike implements PendingOperatorInterface
{
    public function __construct(
        public LikeOp $op,
        public bool $not,
        /** Whether ESCAPE was consumed, so an escape operand follows. */
        public bool $escaping = false,
    ) {}

    /** The same operator with its ESCAPE keyword consumed. */
    public function escaping(): self
    {
        return new self($this->op, $this->not, true);
    }

    #[\Override]
    public function precedence(): Precedence
    {
        return Precedence::Equality;
    }

    #[\Override]
    public function rightAssociative(): bool
    {
        return false;
    }

    #[\Override]
    public function fold(ExpressionStack $stack): void
    {
        $escape = $this->escaping ? $stack->popOperand() : null;
        $right = $stack->popOperand();
        $left = $stack->popOperand();

        $stack->pushOperand(new LikeExpr(
            left: $left,
            right: $right,
            op: $this->op,
            not: $this->not,
            escape: $escape,
            start: $left->start,
            end: $escape->end ?? $right->end,
        ));
    }
}
