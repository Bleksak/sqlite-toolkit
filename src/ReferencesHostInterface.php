<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Where a finished REFERENCES clause goes: a column constraint, or
 * the tail of a table-level FOREIGN KEY.
 *
 * @internal
 */
interface ReferencesHostInterface
{
    /** The state the machine is in once the clause is complete. */
    public function completeReferences(
        ForeignKeyContext $key,
        int $end,
    ): StateInterface;
}
