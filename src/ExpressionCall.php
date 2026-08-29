<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class ExpressionCall
{
    private function __construct() {}

    public static function close(
        ExpressionStack $stack,
        CallFrame $frame,
        Token $token,
    ): StateInterface {
        $stack->closeFrame(empty: true);

        return self::closed($stack, $frame, $token);
    }

    public static function closed(
        ExpressionStack $stack,
        CallFrame $frame,
        Token $token,
    ): StateInterface {
        $call = ExpressionFrameBuilder::call($frame, $token->end);
        $host = $stack->host;

        return $host instanceof CallHostInterface
            ? $host->completeCall($call)
            : new ExpressionCallClosed($stack, $call);
    }
}
