<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Marker for CREATE TABLE bodies (column list or AS SELECT).
 */
interface TableBodyInterface
{
    public int $start { get; }

    public int $end { get; }

    public function toQuery(string $indent = '    '): string;
}
