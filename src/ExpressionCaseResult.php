<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCaseResult extends AbstractExpressionCase
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_WHEN => $this->branch(
                new ExpressionCaseWhenHost(
                    $this->stack,
                    $this->host,
                    $this->case,
                ),
                $token->end,
            ),
            Token::KIND_ELSE => $this->branch(
                new ExpressionCaseElseHost(
                    $this->stack,
                    $this->host,
                    $this->case,
                ),
                $token->end,
            ),
            Token::KIND_END => $this->end($token),
            default => throw ParseError::unexpected($token),
        };
    }
}
