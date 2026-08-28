<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT and select-list items have been consumed, the last
 * one a qualified star; a comma, FROM, the trailing semicolon, the
 * end of input, or an alias is expected.
 */
final class SelectItemQualifiedStar extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::As => new SelectItemQualifiedStarAs(
                $this->start,
                $token->end,
                $this->distinct,
            ),
            TokenKind::Comma => new SelectItemQualifiedStarComma(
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
            TokenKind::Semicolon => new SelectItemQualifiedStarSemicolon(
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
    ): SelectItemQualifiedStarAliased {
        AbstractSelectItem::addToLastItem($token, $temporaryAst);

        return new SelectItemQualifiedStarAliased(
            $this->start,
            $token->end,
            null,
            $this->distinct,
        );
    }
}
