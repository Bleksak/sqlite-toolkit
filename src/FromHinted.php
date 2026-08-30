<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class FromHinted extends AbstractFromTerm
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return (
            FromTermTail::next(
                $this,
                $kind,
                $text,
                $start,
                $end,
            ) ?? $this->joinOrEnd($kind, $text, $start, $end)
        );
    }
}
