<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * @api Marker for all top-level statements.
 */
interface StatementInterface
{
    public int $start { get; }

    public int $end { get; }

    public function render(SqlFormatter $f): string;

    /** Format this statement as a multi-line SQL query. */
    public function toQuery(string $indent = '    '): string;
}
