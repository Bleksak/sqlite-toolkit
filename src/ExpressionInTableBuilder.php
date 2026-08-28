<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InTable;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * The InExpr an "IN table" right-hand side builds.
 *
 * @internal
 */
final class ExpressionInTableBuilder
{
    private function __construct() {}

    public static function of(
        AbstractExpr $left,
        bool $not,
        Token $table,
        ?Token $db,
    ): InExpr {
        $start = $db->start ?? $table->start;

        return new InExpr(
            expr: $left,
            rhs: new InTable(
                name: ExpressionPath::name($table),
                db: $db === null ? null : ExpressionPath::name($db),
                funcArgs: [],
                start: $start,
                end: $table->end,
            ),
            not: $not,
            start: $left->start,
            end: $table->end,
        );
    }
}
