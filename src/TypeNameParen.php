<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TypeNameParen extends AbstractTypeName
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            Token::KIND_PLUS => new TypeNameSign(
                $this->host,
                $this->type,
                false,
            ),
            Token::KIND_MINUS => new TypeNameSign(
                $this->host,
                $this->type,
                true,
            ),
            Token::KIND_INTEGER, Token::KIND_REAL => new TypeNameValue(
                $this->host,
                $this->type->withNumber((int) $token->text, $token->end),
            ),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->type->end);
    }
}
