<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/** @api */
interface UpsertActionInterface
{
    public function toQuery(string $indent = '    '): string;
}
