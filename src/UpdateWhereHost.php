<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class UpdateWhereHost implements ExpressionHostInterface
{
    public function __construct(
        public UpdateContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->where = $expr;

        return new UpdateWhereComplete($this->context, $expr->end);
    }

    public static function begin(
        UpdateContext $context,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(new self($context), $context->numbering),
            $end,
        );
    }
}
