<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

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
                new ExpressionCaseHost(
                    $this->stack,
                    $this->case,
                    CaseSlot::Condition,
                ),
                $end,
            ),
            Token::KIND_ELSE => $this->branch(
                new ExpressionCaseHost(
                    $this->stack,
                    $this->case,
                    CaseSlot::ElseResult,
                ),
                $end,
            ),
            Token::KIND_END => $this->end($kind, $text, $start, $end),
            default => throw ParseError::unexpected($text, $start),
        };
    }
}
