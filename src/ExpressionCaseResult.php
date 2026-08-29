<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionCaseResult extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_WHEN => $this->branch(
                new ExpressionCaseWhenHost($this->stack, $this->case),
                $end,
            ),
            Token::KIND_ELSE => $this->branch(
                new ExpressionCaseElseHost($this->stack, $this->case),
                $end,
            ),
            Token::KIND_END => $this->end($kind, $text, $start, $end),
            default => throw ParseError::unexpected($text, $start),
        };
    }
}
