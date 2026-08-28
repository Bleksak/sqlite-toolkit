<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\SortItem;

/**
 * Where a finished sort list goes. The same list appears in ORDER BY,
 * in an ordered aggregate's argument list, in window definitions and
 * in index columns, so one machine reads it and the host decides what
 * it belongs to.
 *
 * @internal
 */
interface SortListHostInterface
{
    /**
     * The state the machine is in once the list is complete.
     *
     * @param list<SortItem> $items
     */
    public function completeSortList(array $items): StateInterface;
}
