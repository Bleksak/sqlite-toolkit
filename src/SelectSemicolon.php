<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

final class SelectSemicolon extends AbstractCompleteSelect implements
    StatementEndInterface
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        throw ParseError::unexpected($text, $start);
    }
}
