<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and the trailing semicolon have
 * been consumed, the last item an identifier; only the end of input
 * is expected.
 */
final class SelectItemIdentifierSemicolon extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        throw StateMachine::unexpected($token);
    }
}
