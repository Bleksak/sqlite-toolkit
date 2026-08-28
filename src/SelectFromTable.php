<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and a bare FROM table have been
 * consumed; the trailing semicolon is optional.
 */
final class SelectFromTable extends AbstractSelectItem
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Semicolon => new SelectFromTableSemicolon(
                $this->start,
                $this->end,
                $this->fromTable,
                $this->distinct,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
