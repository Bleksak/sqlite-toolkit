<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The AS of a from-term alias has been consumed; the alias name
 * is expected.
 */
final class FromAs extends AbstractFromTerm
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new FromAliased(
            $this->host,
            $this->terms,
            $this->pending->withAlias(ExpressionPath::name($token)),
            $this->numbering,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->pending->end);
    }
}
