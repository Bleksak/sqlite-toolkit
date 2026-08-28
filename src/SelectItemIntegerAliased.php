<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT and integer-literal select-list items have been
 * consumed, the last one with an alias; a comma, FROM, the trailing
 * semicolon, or the end of input is expected.
 */
final class SelectItemIntegerAliased extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Comma => new SelectItemIntegerComma(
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
            TokenKind::Semicolon => new SelectItemIntegerSemicolon(
                $this->start,
                $this->end,
                null,
                $this->distinct,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
