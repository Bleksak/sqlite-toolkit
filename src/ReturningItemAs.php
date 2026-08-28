<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A RETURNING item and AS have been consumed; the alias is
 * expected.
 */
final class ReturningItemAs extends AbstractReturningItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new ReturningItemDone(
            $this->host,
            $this->items,
            $this->numbering,
            $this->aliased(ExpressionPath::name($token)),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->item->end);
    }
}
