<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * @api Right-hand side of an IN expression.
 */
interface InRhsInterface
{
    public function render(SqlFormatter $f): string;
}
