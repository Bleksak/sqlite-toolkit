<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

final class TargetTableIndexed extends AbstractTargetTable
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_BY) {
            throw ParseError::unexpected($text, $start);
        }

        return new TargetTableIndexedBy($this->host, $this->target);
    }
}
