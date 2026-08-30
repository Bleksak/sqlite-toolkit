<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class FromJoined extends AbstractFromTerm
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return $this->joinOrEnd($kind, $text, $start, $end);
    }
}
