<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCaseOperand extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_WHEN) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->branch(
            new ExpressionCaseHost(
                $this->stack,
                $this->case,
                CaseSlot::Condition,
            ),
            $end,
        );
    }
}
