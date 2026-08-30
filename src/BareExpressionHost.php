<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class BareExpressionHost implements ExpressionHostInterface
{
    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new BareExpressionComplete($expr);
    }

    public static function begin(): ExpressionState
    {
        return ExpressionState::operand(new ExpressionStack(new self()), 0);
    }
}
