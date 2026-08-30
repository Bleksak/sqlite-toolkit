<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\InExpr;
use Bleksak\SqliteToolkit\Ast\InTable;
use Bleksak\SqliteToolkit\Ast\Name;

final class ExpressionInTableBuilder
{
    private function __construct() {}

    public static function of(
        AbstractExpr $left,
        bool $not,
        Name $table,
        ?Name $db,
    ): InExpr {
        $start = $db->start ?? $table->start;

        return new InExpr(
            expr: $left,
            rhs: new InTable(
                name: $table,
                db: $db,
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
