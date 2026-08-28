<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\Precedence;

/**
 * "BETWEEN", optionally negated, awaiting its bounds. The AND that
 * separates the bounds belongs to the BETWEEN, not to boolean AND,
 * so the operator records whether it has been seen: until then an
 * AND token is the separator, afterwards it is boolean AND and folds
 * this operator.
 *
 * @internal
 */
final readonly class PendingBetween implements PendingOperatorInterface
{
    public function __construct(
        public bool $not,
        /** Whether the AND separating the bounds has been consumed. */
        public bool $separated = false,
    ) {}

    /** The same operator with its AND separator consumed. */
    public function separated(): self
    {
        return new self($this->not, true);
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
        $high = $stack->popOperand();
        $low = $stack->popOperand();
        $expr = $stack->popOperand();

        $stack->pushOperand(new BetweenExpr(
            expr: $expr,
            low: $low,
            high: $high,
            not: $this->not,
            start: $expr->start,
            end: $high->end,
        ));
    }
}
