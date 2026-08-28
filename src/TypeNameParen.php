<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The opening parenthesis of a type's precision, or the comma
 * before its scale, has been consumed; a signed number is expected.
 */
final class TypeNameParen extends AbstractTypeName
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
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
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->type->end);
    }
}
