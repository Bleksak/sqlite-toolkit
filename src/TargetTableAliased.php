<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class TargetTableAliased extends AbstractTargetTable
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return (
            TargetTableHint::next(
                $this->host,
                $this->target,
                $kind,
                $text,
                $start,
                $end,
            ) ?? $this->endOfTarget($kind, $text, $start, $end)
        );
    }
}
