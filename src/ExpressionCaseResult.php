<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCaseResult extends AbstractExpressionCase
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::When => $this->branch(
                new ExpressionCaseWhenHost(
                    $this->stack,
                    $this->host,
                    $this->case,
                ),
                $token->end,
            ),
            TokenKind::Else => $this->branch(
                new ExpressionCaseElseHost(
                    $this->stack,
                    $this->host,
                    $this->case,
                ),
                $token->end,
            ),
            TokenKind::End => $this->end($token),
            default => throw ParseError::unexpected($token),
        };
    }
}
