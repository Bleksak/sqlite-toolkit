<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Right-hand side of an IN expression.
 */
interface InRhsInterface
{
    public function toQuery(string $indent = '    '): string;
}
