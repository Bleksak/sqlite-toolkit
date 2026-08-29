<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TypeNameParen extends AbstractTypeName
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Plus => new TypeNameSign(
                $this->host,
                $this->type,
                false,
            ),
            TokenKind::Minus => new TypeNameSign(
                $this->host,
                $this->type,
                true,
            ),
            TokenKind::Integer, TokenKind::Real => new TypeNameValue(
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
