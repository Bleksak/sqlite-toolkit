<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TypeNameWords extends AbstractTypeName
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_LEFT_PAREN) {
            return new TypeNameParen($this->host, $this->type);
        }

        if (
            !Token::isName($token->kind)
            || ColumnConstraint::startsWithName($token->kind)
        ) {
            return $this->endOfType($token);
        }

        return new self($this->host, $this->type->withWord($token));
    }
}
