<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A WHEN … THEN branch is complete; another WHEN, the ELSE
 * result, or END is expected.
 */
final class ExpressionCaseResult extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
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
            default => throw StateMachine::unexpected($token),
        };
    }
}
