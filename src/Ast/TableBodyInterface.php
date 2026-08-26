<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * @api Marker for CREATE TABLE bodies (column list or AS SELECT).
 */
interface TableBodyInterface
{
    public int $start { get; }

    public int $end { get; }

    public function render(SqlFormatter $f): string;
}
