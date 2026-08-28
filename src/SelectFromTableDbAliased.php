<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, a database-qualified FROM table,
 * and the table alias have been consumed; the trailing semicolon is
 * expected.
 */
final class SelectFromTableDbAliased extends AbstractSelectItem
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        int $start,
        /** Offset just after the alias. */
        int $end,
        /** The table-name token of the FROM clause. */
        ?Token $fromTable,
        /** The ALL/DISTINCT modifier of the select. */
        Distinct $distinct,
        /** The database-name token of the FROM clause. */
        ?Token $fromDb,
        /** The alias token of the FROM table. */
        Token $fromAlias,
    ) {
        parent::__construct(
            $start,
            $end,
            $fromTable,
            $distinct,
            $fromDb,
            $fromAlias,
        );
    }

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
                $this->fromDb,
                $this->fromAlias,
            ),
            default => throw StateMachine::unexpected($token),
        };
    }
}
