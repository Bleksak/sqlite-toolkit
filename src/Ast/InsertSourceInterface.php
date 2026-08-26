<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * @api Marker for the source rows of an INSERT statement.
 */
interface InsertSourceInterface
{
    public function render(SqlFormatter $f): string;
}
