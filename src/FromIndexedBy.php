<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api INDEXED BY has been consumed; the index name is expected.
 */
final class FromIndexedBy extends AbstractFromTerm
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new FromHinted(
            $this->host,
            $this->terms,
            $this->pending->withIndexHint(new IndexHint(
                notIndexed: false,
                name: ExpressionPath::name($token),
                start: $this->pending->end,
                end: $token->end,
            )),
            $this->numbering,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->pending->end);
    }
}
