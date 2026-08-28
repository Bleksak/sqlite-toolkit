<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT and a star select-list item have been consumed; a
 * comma, FROM, the trailing semicolon, or the end of input is
 * expected.
 */
final class SelectItemStar extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::As => new SelectItemStarAs(
                $this->start,
                $token->end,
                $this->distinct,
            ),
            TokenKind::Comma => new SelectItemStarComma(
                $this->start,
                $token->end,
                $this->distinct,
            ),
            TokenKind::From => new SelectFrom(
                $this->start,
                $token->end,
                $this->distinct,
            ),
            TokenKind::Where => new ExpressionOperand(
                new ExpressionStack(),
                new SelectWhereHost(
                    $this->start,
                    $this->distinct,
                    $this->completedTerms(),
                ),
                $token->end,
            ),
            TokenKind::Limit => new SelectLimit(
                $this->start,
                $token->end,
                $this->distinct,
                $this->completedTerms(),
            ),
            TokenKind::Semicolon => new SelectItemStarSemicolon(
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
    ): SelectItemStarAliased {
        AbstractSelectItem::addToLastItem($token, $temporaryAst);

        return new SelectItemStarAliased(
            $this->start,
            $token->end,
            null,
            $this->distinct,
        );
    }
}
