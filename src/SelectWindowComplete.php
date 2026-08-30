<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class SelectWindowComplete extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return new SelectWindow($this->context, $end);
        }

        if ($kind === Token::KIND_SEMICOLON) {
            return new SelectSemicolon($this->context, $this->end);
        }

        return (
            SelectClause::next(
                $this->context,
                $kind,
                $text,
                $start,
                $end,
                [
                    Token::KIND_WINDOW,
                    Token::KIND_ORDER,
                    Token::KIND_LIMIT,
                ],
            ) ?? $this->compound(
                $kind,
                $text,
                $start,
                $end,
            ) ?? $this->endOfSelect($kind, $text, $start, $end)
        );
    }
}
