<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A type's precision has been consumed; the comma before its
 * scale or the closing parenthesis is expected. After the scale only
 * the closing parenthesis is.
 */
final class TypeNameValue extends AbstractTypeName
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma && $this->type->scale === null) {
            return new TypeNameParen($this->host, $this->type);
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new TypeNameClosed(
            $this->host,
            $this->type->withEnd($token->end),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->type->end);
    }
}
