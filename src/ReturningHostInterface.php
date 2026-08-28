<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\SelectItem;

/**
 * Where a finished RETURNING list goes. INSERT, UPDATE and DELETE all
 * take one, and its items are result columns like a select list's.
 *
 * @internal
 */
interface ReturningHostInterface
{
    /**
     * The state the machine is in once the list is complete.
     *
     * @param list<SelectItem> $items
     */
    public function completeReturning(array $items): StateInterface;
}
