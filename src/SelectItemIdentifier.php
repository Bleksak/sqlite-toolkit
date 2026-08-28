<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT and select-list items (integer literals and
 * identifiers) have been consumed, the last one an identifier; a
 * comma, FROM, the trailing semicolon, or the end of input is
 * expected.
 */
final class SelectItemIdentifier extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Comma => new SelectItemIdentifierComma(
                $this->start,
                $token->end,
                $this->distinct,
            ),
            TokenKind::From => new SelectFrom(
                $this->start,
                $token->end,
                $this->distinct,
            ),
            TokenKind::Semicolon => new SelectItemIdentifierSemicolon(
                $this->start,
                $this->end,
                null,
                $this->distinct,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
