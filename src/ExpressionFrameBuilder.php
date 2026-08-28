<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InList;

/**
 * The expression a closed parenthesis builds, decided by what the
 * parenthesis turned out to be.
 *
 * @internal
 */
final class ExpressionFrameBuilder
{
    private function __construct() {}

    public static function of(ExpressionFrame $frame, int $end): AbstractExpr
    {
        if ($frame instanceof CallFrame) {
            return self::call($frame, $end);
        }

        if ($frame instanceof InListFrame) {
            return new InExpr(
                expr: $frame->left,
                rhs: new InList(
                    items: $frame->items,
                    start: $frame->start,
                    end: $end,
                ),
                not: $frame->not,
                start: $frame->left->start,
                end: $end,
            );
        }

        return ExpressionStack::grouped($frame->items, $frame->start, $end);
    }

    /** The Call a closed argument list builds. */
    public static function call(CallFrame $frame, int $end): Call
    {
        return new Call(
            name: ExpressionPath::name($frame->call->name),
            args: $frame->items,
            star: $frame->call->star,
            distinct: $frame->call->distinct,
            orderBy: $frame->call->orderBy,
            filter: null,
            window: null,
            start: $frame->call->name->start,
            end: $end,
        );
    }
}
