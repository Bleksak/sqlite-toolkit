<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class DeleteWhereHost implements ExpressionHostInterface
{
    public function __construct(
        public DeleteContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->where = $expr;

        return new DeleteWhereComplete($this->context, $expr->end);
    }

    public static function begin(
        DeleteContext $context,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(new self($context), $context->numbering),
            $end,
        );
    }
}
