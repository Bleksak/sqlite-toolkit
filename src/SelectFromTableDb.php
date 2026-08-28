<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and a database-qualified FROM
 * table have been consumed; the table alias, a comma for the next
 * from-term, or the trailing semicolon is expected.
 */
final class SelectFromTableDb extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::As => new SelectFromTableDbAs(
                $this->start,
                $token->end,
                $this->fromTable,
                $this->distinct,
                $this->fromDb,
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

    private function aliased(Token $token): SelectFromTableDbAliased
    {
        return new SelectFromTableDbAliased(
            $this->start,
            $token->end,
            $this->fromTable,
            $this->distinct,
            $this->fromDb,
            $token,
            $this->fromTerms,
            $this->fromComma,
        );
    }
}
