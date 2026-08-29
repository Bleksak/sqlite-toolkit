<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/** @api */
interface InsertSourceInterface
{
    public function toQuery(string $indent = '    '): string;
}
