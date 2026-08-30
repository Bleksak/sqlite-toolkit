<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TypeNameParen extends AbstractTypeName
{
    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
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
                $this->type->withNumber((int) $text, $end),
            ),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->type->end);
    }
}
