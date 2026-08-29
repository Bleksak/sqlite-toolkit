<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class BareExpressionHost implements ExpressionHostInterface
{
    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new BareExpressionComplete($expr);
    }

    public static function begin(): ExpressionOperand
    {
        return new ExpressionOperand(new ExpressionStack(), new self(), 0);
    }
}
