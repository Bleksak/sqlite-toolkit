<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

/** @api */
interface UpsertActionInterface
{
    public function toQuery(string $indent = '    '): string;
}
