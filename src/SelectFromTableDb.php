<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A database-qualified FROM table has been consumed; the table
 * alias, a comma for the next from-term, the next clause, the
 * trailing semicolon, or the end of input is expected.
 */
final class SelectFromTableDb extends AbstractCompleteSelect
{
    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        \assert($this->fromTable !== null);

        if ($token->kind === TokenKind::As) {
            return new SelectFromTableAs(
                $this->context,
                $token->end,
                $this->fromTable,
                $this->fromDb,
                $this->fromComma,
            );
        }

        return (
            SelectFromTerm::next($this, $token) ?? $this->endOfSelect(
                $token,
                $temporaryAst,
            )
        );
    }
}
