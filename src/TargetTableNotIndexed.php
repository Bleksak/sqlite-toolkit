<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The NOT of a NOT INDEXED hint has been consumed; INDEXED is
 * expected.
 */
final class TargetTableNotIndexed extends AbstractTargetTable
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Indexed) {
            throw StateMachine::unexpected($token);
        }

        return new TargetTableHinted(
            $this->host,
            $this->target->withIndexHint(new IndexHint(
                notIndexed: true,
                name: null,
                start: $this->target->end,
                end: $token->end,
            )),
        );
    }
}
