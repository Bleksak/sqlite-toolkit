<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A declared type with a precision is complete; the token after
 * it belongs to whatever the type was part of.
 */
final class TypeNameClosed extends AbstractTypeName
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return $this->endOfType($token, $temporaryAst);
    }
}
