<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class SortItemDone extends AbstractSortItem
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return $this->endOfList($kind, $text, $start, $end);
    }
}
