<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A bare FROM table has been consumed; the dot of a database
 * qualification, the table alias, a comma for the next from-term,
 * the next clause, the trailing semicolon, or the end of input is
 * expected.
 */
final class SelectFromTable extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        \assert($this->fromTable !== null);

        return match ($token->kind) {
            TokenKind::As => new SelectFromTableAs(
                $this->context,
                $token->end,
                $this->fromTable,
                $this->fromDb,
                $this->fromComma,
            ),
            TokenKind::Dot => new SelectFromTableDot(
                $this->context,
                $token->end,
                $this->fromTable,
                $this->fromComma,
            ),
            default => SelectFromTerm::next(
                $this,
                $token,
            ) ?? $this->endOfSelect($token, $temporaryAst),
        };
    }
}
