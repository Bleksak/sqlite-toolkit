<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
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
        if ($token->kind === TokenKind::Select) {
            return new SelectCoreStart(
                new SelectContext($token->start),
                $token->end,
            );
        }

        // Not a statement: the input is a bare expression, which the
        // query builders parse to turn SQL fragments into nodes.
        return BareExpressionHost::begin()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete(0);
    }
}
