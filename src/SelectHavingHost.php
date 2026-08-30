<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class SelectHavingHost implements ExpressionHostInterface
{
    public function __construct(
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->having = $expr;

        return new SelectHavingComplete($this->context, $expr->end);
    }

    public static function begin(
        SelectContext $context,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(new self($context), $context->numbering),
            $end,
        );
    }
}
