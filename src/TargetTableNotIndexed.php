<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\IndexHint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TargetTableNotIndexed extends AbstractTargetTable
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_INDEXED) {
            throw ParseError::unexpected($text, $start);
        }

        return new TargetTableHinted(
            $this->host,
            $this->target->withIndexHint(new IndexHint(
                notIndexed: true,
                name: null,
                start: $this->target->end,
                end: $end,
            )),
        );
    }
}
