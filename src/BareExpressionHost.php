<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives an expression parsed on its own, with no statement around
 * it. The builders use that to turn SQL fragments into nodes.
 *
 * @internal
 */
final readonly class BareExpressionHost implements ExpressionHostInterface
{
    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new BareExpressionComplete($expr);
    }

    /** Begins an expression that is the whole input. */
    public static function begin(): ExpressionOperand
    {
        return new ExpressionOperand(new ExpressionStack(), new self(), 0);
    }
}
