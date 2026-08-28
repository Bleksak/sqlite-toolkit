<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The trailing semicolon has been consumed; only the end of
 * input is expected.
 */
final class SelectSemicolon extends AbstractCompleteSelect implements
    StatementEndInterface
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        throw StateMachine::unexpected($token);
    }
}
