<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\IsExpr;
use Bleksak\SqliteParser\Ast\Precedence;

/**
 * "IS" or "IS NOT" awaiting its right operand — including the
 * "IS [NOT] DISTINCT FROM" spellings, which mean the same thing.
 * The IS NULL / IS NOT NULL forms never reach here: they build an
 * IsExpr with no right operand as soon as NULL is consumed.
 *
 * @internal
 */
final readonly class PendingIs implements PendingOperatorInterface
{
    public function __construct(
        /** IsMode::Is or IsMode::IsNot. */
        public IsMode $mode,
    ) {}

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
        $right = $stack->popOperand();
        $left = $stack->popOperand();

        $stack->pushOperand(new IsExpr(
            left: $left,
            right: $right,
            mode: $this->mode,
            start: $left->start,
            end: $right->end,
        ));
    }
}
