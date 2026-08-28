<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api INDEXED has been consumed; BY is expected.
 */
final class TargetTableIndexed extends AbstractTargetTable
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::By) {
            throw StateMachine::unexpected($token);
        }

        return new TargetTableIndexedBy($this->host, $this->target);
    }
}
