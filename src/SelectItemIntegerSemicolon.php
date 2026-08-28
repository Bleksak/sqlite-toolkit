<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, a single integer-literal item, and the trailing
 * semicolon have been consumed; only the end of input is expected.
 */
final class SelectItemIntegerSemicolon extends AbstractSelectIntegerItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        throw StateMachine::unexpected($token);
    }
}
