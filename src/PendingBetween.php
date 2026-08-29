<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\BetweenExpr;
use Bleksak\SqliteParser\Ast\Precedence;

/** @internal */
final readonly class PendingBetween implements PendingOperatorInterface
{
    public function __construct(
        public bool $not,
        public bool $separated = false,
    ) {}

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
