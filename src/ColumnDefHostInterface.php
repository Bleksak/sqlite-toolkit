<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Where a finished column definition goes: a CREATE TABLE body, or
 * ALTER TABLE ADD COLUMN.
 *
 * @internal
 */
interface ColumnDefHostInterface
{
    /** The state the machine is in once the column is complete. */
    public function completeColumnDef(
        ColumnDefContext $column,
        int $end,
    ): StateInterface;
}
