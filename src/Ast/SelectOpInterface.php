<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * @api Marker for query bodies (single, compound, values).
 */
interface SelectOpInterface
{
    public function render(SqlFormatter $f): string;
}
