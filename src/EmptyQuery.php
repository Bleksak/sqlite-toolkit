<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The starting state: no tokens have been seen yet. A parse
 * that ends here is incomplete input.
 */
final class EmptyQuery implements StateInterface
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Select) {
            throw StateMachine::unexpected($token);
        }

        return new SelectCoreStart($token->start, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): StatementInterface
    {
        throw StateMachine::incomplete(0);
    }
}
