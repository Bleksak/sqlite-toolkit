<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A FROM table and its alias have been consumed; a comma for the
 * next from-term, the next clause, the trailing semicolon, or the end
 * of input is expected.
 */
final class SelectFromTableAliased extends AbstractCompleteSelect
{
    public function __construct(
        /** The clauses of the select read so far. */
        SelectContext $context,
        /** Offset just after the alias. */
        int $end,
        /** The table-name token. */
        Token $fromTable,
        /** Its database-name token, if the table is qualified. */
        ?Token $fromDb,
        /** The alias token. */
        Token $fromAlias,
        /** The comma token that joined this term, if not the first. */
        ?Token $fromComma,
    ) {
        parent::__construct(
            $context,
            $end,
            $fromTable,
            $fromDb,
            $fromAlias,
            $fromComma,
        );
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return (
            SelectFromTerm::next($this, $token) ?? $this->endOfSelect(
                $token,
                $temporaryAst,
            )
        );
    }
}
