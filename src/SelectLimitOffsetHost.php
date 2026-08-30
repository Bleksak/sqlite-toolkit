<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class SelectLimitOffsetHost implements ExpressionHostInterface
{
    public function __construct(
        public SelectContext $context,
        public AbstractExpr $count,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->limit = new LimitContext($this->count, $expr);

        return new SelectLimitAndOffset($this->context, $expr->end);
    }

    public static function begin(
        SelectContext $context,
        AbstractExpr $count,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(
                new self($context, $count),
                $context->numbering,
            ),
            $end,
        );
    }
}
