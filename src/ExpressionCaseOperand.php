<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The operand of a "CASE operand WHEN …" has been consumed; the
 * first WHEN is expected.
 */
final class ExpressionCaseOperand extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::When) {
            throw StateMachine::unexpected($token);
        }

        return $this->branch(
            new ExpressionCaseWhenHost($this->stack, $this->host, $this->case),
            $token->end,
        );
    }
}
