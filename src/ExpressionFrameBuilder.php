<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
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
        if ($frame->kind === ExpressionFrameKind::InList) {
            \assert($frame->inLeft !== null);

            return new InExpr(
                expr: $frame->inLeft,
                rhs: new InList(
                    items: $frame->items,
                    start: $frame->start,
                    end: $end,
                ),
                not: $frame->inNot,
                start: $frame->inLeft->start,
                end: $end,
            );
        }

        return ExpressionStack::grouped($frame->items, $frame->start, $end);
    }
}
