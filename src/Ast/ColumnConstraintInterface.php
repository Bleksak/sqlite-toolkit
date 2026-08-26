<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Marker for column-level constraints.
 */
interface ColumnConstraintInterface
{
    public int $start { get; }

    public int $end { get; }

    public function toQuery(string $indent = '    '): string;
}
