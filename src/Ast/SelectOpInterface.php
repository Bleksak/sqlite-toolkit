<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Marker for query bodies (single, compound, values).
 */
interface SelectOpInterface
{
    public function toQuery(string $indent = '    '): string;
}
