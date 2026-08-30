<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class ExpressionCall
{
    private function __construct() {}

    public static function close(
        ExpressionStack $stack,
        CallFrame $frame,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $stack->closeFrame(empty: true);

        return self::closed($stack, $frame, $kind, $text, $start, $end);
    }

    public static function closed(
        ExpressionStack $stack,
        CallFrame $frame,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $call = ExpressionFrameBuilder::call($frame, $end);
        $host = $stack->host;

        return $host instanceof CallHostInterface
            ? $host->completeCall($call)
            : new ExpressionCallClosed($stack, $call);
    }
}
