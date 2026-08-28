<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A declared type may start here. It may also be absent — a
 * column needs no type and CAST accepts an empty one — so any token
 * that is not a type word ends it right away.
 */
final class TypeNameStart extends AbstractTypeName
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (
            !$token->kind->isName()
            || ColumnConstraint::startsWithName($token->kind)
        ) {
            return $this->endOfType($token, $temporaryAst);
        }

        return new TypeNameWords($this->host, $this->type->withWord($token));
    }
}
