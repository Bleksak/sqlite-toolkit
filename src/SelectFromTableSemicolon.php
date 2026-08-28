<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, a bare FROM table, and the
 * trailing semicolon have been consumed; only the end of input is
 * expected.
 */
final class SelectFromTableSemicolon extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        throw StateMachine::unexpected($token);
    }
}
