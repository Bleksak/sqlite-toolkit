<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * @api Marker for the action of an upsert (ON CONFLICT DO ...).
 */
interface UpsertActionInterface
{
    public function render(SqlFormatter $f): string;
}
