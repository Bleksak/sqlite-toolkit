<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and a bare FROM table have been
 * consumed; the dot of a database qualification, the table alias,
 * or the trailing semicolon is expected.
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
            ),
            TokenKind::Dot => new SelectFromTableDot(
                $this->start,
                $token->end,
                $this->fromTable,
                $this->distinct,
            ),
            TokenKind::Semicolon => new SelectFromTableSemicolon(
                $this->start,
                $this->end,
                $this->fromTable,
                $this->distinct,
                null,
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
        );
    }
}
