<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\SetItem;

/**
 * Where a finished SET list goes: an UPDATE, or the DO UPDATE of an
 * upsert.
 *
 * @internal
 */
interface SetListHostInterface
{
    /**
     * The state the machine is in once the list is complete.
     *
     * @param list<SetItem> $sets
     */
    public function completeSetList(array $sets): StateInterface;
}
