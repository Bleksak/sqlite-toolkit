<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The index hint of a target table has been consumed; the rest of
 * the statement follows.
 */
final class TargetTableHinted extends AbstractTargetTable
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return $this->endOfTarget($token, $temporaryAst);
    }
}
