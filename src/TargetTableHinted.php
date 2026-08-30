<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class TargetTableHinted extends AbstractTargetTable
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return $this->endOfTarget($kind, $text, $start, $end);
    }
}
