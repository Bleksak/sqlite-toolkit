<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * Closing a call whose argument list ends without a final argument
 * expression — "f()", "count(*)" and "f(ORDER BY y)".
 *
 * @internal
 */
final class ExpressionCall
{
    private function __construct() {}

    public static function close(
        ExpressionStack $stack,
        ExpressionHostInterface $host,
        CallFrame $frame,
        Token $token,
    ): StateInterface {
        $stack->closeFrame(empty: true);

        return self::closed($stack, $host, $frame, $token);
    }

    /** The state after a call whose frame is already closed. */
    public static function closed(
        ExpressionStack $stack,
        ExpressionHostInterface $host,
        CallFrame $frame,
        Token $token,
    ): StateInterface {
        $call = ExpressionFrameBuilder::call($frame, $token->end);

        // A table-valued function ends here; a call in an expression
        // may still take FILTER and OVER.
        return $host instanceof CallHostInterface
            ? $host->completeCall($call)
            : new ExpressionCallClosed($stack, $host, $call);
    }
}
