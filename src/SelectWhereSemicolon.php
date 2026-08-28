<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, the select list, an optional FROM clause, a complete
 * WHERE expression, and the trailing semicolon have been consumed;
 * only the end of input is expected.
 */
final class SelectWhereSemicolon extends AbstractSelectItem
{
    /**
     * @param list<FromTermContext> $fromTerms
     */
    public function __construct(
        /** Offset of the SELECT keyword. */
        int $start,
        /** Offset just before the semicolon. */
        int $end,
        /** The ALL/DISTINCT modifier of the select. */
        Distinct $distinct,
        /** The completed from-terms of the FROM clause. */
        array $fromTerms,
        /** The WHERE expression. */
        AbstractExpr $where,
    ) {
        parent::__construct(
            start: $start,
            end: $end,
            distinct: $distinct,
            fromTerms: $fromTerms,
            where: $where,
        );
    }

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        throw StateMachine::unexpected($token);
    }
}
