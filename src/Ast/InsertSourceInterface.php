<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Marker for the source rows of an INSERT statement.
 */
interface InsertSourceInterface
{
    public function toQuery(string $indent = '    '): string;
}
