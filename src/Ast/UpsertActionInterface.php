<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api Marker for the action of an upsert (ON CONFLICT DO ...).
 */
interface UpsertActionInterface
{
    public function toQuery(string $indent = '    '): string;
}
