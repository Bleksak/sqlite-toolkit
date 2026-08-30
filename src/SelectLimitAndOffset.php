<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class SelectLimitAndOffset extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_SEMICOLON) {
            return (
                $this->compound(
                    $kind,
                    $text,
                    $start,
                    $end,
                ) ?? $this->endOfSelect($kind, $text, $start, $end)
            );
        }

        return new SelectSemicolon($this->context, $this->end);
    }
}
