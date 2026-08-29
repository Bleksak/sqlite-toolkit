<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TypeNameWords extends AbstractTypeName
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::LeftParen) {
            return new TypeNameParen($this->host, $this->type);
        }

        if (
            !$token->kind->isName()
            || ColumnConstraint::startsWithName($token->kind)
        ) {
            return $this->endOfType($token);
        }

        return new self($this->host, $this->type->withWord($token));
    }
}
