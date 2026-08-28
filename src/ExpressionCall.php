<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * Shared handling of the call whose argument list is the innermost
 * open frame.
 *
 * @internal
 */
final class ExpressionCall
{
    private function __construct() {}

    /** The call being read. */
    public static function of(ExpressionStack $stack): CallContext
    {
        $call = $stack->currentFrame()->call;
        \assert($call !== null);

        return $call;
    }

    /**
     * Closes a call whose argument list ends without a final argument
     * expression — "f()", "count(*)" and "f(ORDER BY y)".
     */
    public static function close(
        ExpressionStack $stack,
        ExpressionHostInterface $host,
        Token $token,
    ): ExpressionCallClosed {
        $frame = $stack->closeFrame(empty: true);

        $call = ExpressionFrameBuilder::of($frame, $token->end);
        \assert($call instanceof Call);

        return new ExpressionCallClosed($stack, $host, $call);
    }
}
