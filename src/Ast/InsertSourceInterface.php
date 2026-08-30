<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

/** @api */
interface InsertSourceInterface
{
    public function toQuery(string $indent = '    '): string;
}
