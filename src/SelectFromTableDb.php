<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and a database-qualified FROM
 * table have been consumed; the table alias or the trailing
 * semicolon is expected.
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
            ),
            TokenKind::Semicolon => new SelectFromTableSemicolon(
                $this->start,
                $this->end,
                $this->fromTable,
                $this->distinct,
                $this->fromDb,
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
        );
    }
}
