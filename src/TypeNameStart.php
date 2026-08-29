<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TypeNameStart extends AbstractTypeName
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            !$token->kind->isName()
            || ColumnConstraint::startsWithName($token->kind)
        ) {
            return $this->endOfType($token);
        }

        return new TypeNameWords($this->host, $this->type->withWord($token));
    }
}
