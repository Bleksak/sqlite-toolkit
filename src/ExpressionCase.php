<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCase extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_WHEN) {
            return $this->branch(
                new ExpressionCaseHost(
                    $this->stack,
                    $this->case,
                    CaseSlot::Condition,
                ),
                $end,
            );
        }

        return $this->branch(
            new ExpressionCaseHost(
                $this->stack,
                $this->case,
                CaseSlot::Operand,
            ),
            $this->case->start,
        )->next($kind, $text, $start, $end);
    }
}
