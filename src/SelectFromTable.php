<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and a bare FROM table have been
 * consumed; the dot of a database qualification, the table alias,
 * a comma for the next from-term, or the trailing semicolon is
 * expected.
 */
final class SelectFromTable extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::As => new SelectFromTableAs(
                $this->start,
                $token->end,
                $this->fromTable,
                $this->distinct,
                $this->fromTerms,
                $this->fromComma,
            ),
            TokenKind::Comma => new SelectFromComma(
                $this->start,
                $token->end,
                $this->distinct,
                $this->completedTerms(),
                $token,
            ),
            TokenKind::Dot => new SelectFromTableDot(
                $this->start,
                $token->end,
                $this->fromTable,
                $this->distinct,
                $this->fromTerms,
                $this->fromComma,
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
            TokenKind::Semicolon => new SelectFromTableSemicolon(
                $this->start,
                $this->end,
                null,
                $this->distinct,
                null,
                null,
                $this->completedTerms(),
                null,
            ),
            default => $token->kind->isName()
                ? $this->aliased($token)
                : throw StateMachine::unexpected($token),
        };
    }

    private function aliased(Token $token): SelectFromTableAliased
    {
        return new SelectFromTableAliased(
            $this->start,
            $token->end,
            $this->fromTable,
            $this->distinct,
            null,
            $token,
            $this->fromTerms,
            $this->fromComma,
        );
    }
}
