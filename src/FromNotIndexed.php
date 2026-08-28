<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The NOT of a NOT INDEXED hint has been consumed; INDEXED is
 * expected.
 */
final class FromNotIndexed extends AbstractFromTerm
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Indexed) {
            throw StateMachine::unexpected($token);
        }

        return new FromHinted(
            $this->host,
            $this->terms,
            $this->pending->withIndexHint(new IndexHint(
                notIndexed: true,
                name: null,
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
