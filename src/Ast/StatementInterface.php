<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

/** @api */
interface StatementInterface
{
    public int $start { get; }

    public int $end { get; }

    public function toQuery(string $indent = '    '): string;
}
