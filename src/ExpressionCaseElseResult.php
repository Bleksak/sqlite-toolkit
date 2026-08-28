<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The ELSE result has been consumed; END is expected.
 */
final class ExpressionCaseElseResult extends AbstractExpressionCase
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::End) {
            throw StateMachine::unexpected($token);
        }

        return $this->end($token);
    }
}
