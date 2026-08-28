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
            TokenKind::As => new SelectItemIdentifierAs(
                $this->start,
                $token->end,
                $this->distinct,
            ),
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
            default => $token->kind->isName()
                ? $this->aliased($token, $temporaryAst)
                : throw StateMachine::unexpected($token),
        };
    }

    private function aliased(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): SelectItemIdentifierAliased {
        AbstractSelectItem::addAlias($token, $temporaryAst);

        return new SelectItemIdentifierAliased(
            $this->start,
            $token->end,
            null,
            $this->distinct,
        );
    }
}
