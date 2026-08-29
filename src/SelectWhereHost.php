<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class SelectWhereHost implements ExpressionHostInterface
{
    public function __construct(
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->where = $expr;

        return new SelectWhereComplete($this->context, $expr->end);
    }

    public static function begin(
        SelectContext $context,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context),
            $end,
        );
    }
}
