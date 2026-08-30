<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class TypeNameClosed extends AbstractTypeName
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return $this->endOfType($kind, $text, $start, $end);
    }
}
