<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Marker for all top-level statements.
 */
interface StatementInterface
{
    public int $start { get; }

    public int $end { get; }
}
