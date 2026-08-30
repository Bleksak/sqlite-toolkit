<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCaseElseResult extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_END) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->end($kind, $text, $start, $end);
    }
}
