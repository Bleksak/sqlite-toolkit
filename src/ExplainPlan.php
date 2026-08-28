<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api EXPLAIN QUERY PLAN has been consumed; the statement being
 * explained is expected.
 */
final class ExplainPlan implements StateInterface
{
    public function __construct(
        /** Offset of the EXPLAIN keyword. */
        public int $start,
        /** Offset just after PLAN. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        // EXPLAIN takes a statement, never a bare expression: the
        // engine rejects "EXPLAIN 1 + 1" as a syntax error.
        $statement = StatementStart::of($token);

        if ($statement === null) {
            throw StateMachine::unexpected($token);
        }

        return new ExplainStatement($this->start, true, $statement);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
