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
        return Invariant::present(
            $stack->currentFrame()->call,
            'the call being read',
        );
    }

    /**
     * Closes a call whose argument list ends without a final argument
     * expression — "f()", "count(*)" and "f(ORDER BY y)".
     */
    public static function close(
        ExpressionStack $stack,
        ExpressionHostInterface $host,
        Token $token,
    ): StateInterface {
        $frame = $stack->closeFrame(empty: true);

        $call = Invariant::instanceOf(
            ExpressionFrameBuilder::of($frame, $token->end),
            Call::class,
            'a closed call frame',
        );

        // A table-valued function ends here; a call in an expression
        // may still take FILTER and OVER.
        return $host instanceof CallHostInterface
            ? $host->completeCall($call)
            : new ExpressionCallClosed($stack, $host, $call);
    }
}
