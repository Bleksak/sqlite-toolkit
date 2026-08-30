<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Enum\IsMode;
use Bleksak\SqliteToolkit\Ast\IsExpr;
use Bleksak\SqliteToolkit\Ast\Precedence;

final readonly class PendingIs implements PendingOperatorInterface
{
    public function __construct(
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

        $stack->operands[] = new IsExpr(
            left: $left,
            right: $right,
            mode: $this->mode,
            start: $left->start,
            end: $right->end,
        );
    }
}
