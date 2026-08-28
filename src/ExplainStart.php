<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api EXPLAIN has been consumed; QUERY PLAN or the statement being
 * explained is expected.
 */
final class ExplainStart implements StateInterface
{
    public function __construct(
        /** Offset of the EXPLAIN keyword. */
        public int $start,
        /** Offset just after EXPLAIN. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Query) {
            return new ExplainQuery($this->start, $token->end);
        }

        // EXPLAIN takes a statement, never a bare expression: the
        // engine rejects "EXPLAIN 1 + 1" as a syntax error.
        $statement = StatementStart::of($token);

        if ($statement === null) {
            throw StateMachine::unexpected($token);
        }

        return new ExplainStatement($this->start, false, $statement);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
