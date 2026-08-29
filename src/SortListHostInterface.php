<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\SortItem;

/** @internal */
interface SortListHostInterface
{
    /** @param list<SortItem> $items */
    public function completeSortList(array $items): StateInterface;
}
