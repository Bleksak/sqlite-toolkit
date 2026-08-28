<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api EXPLAIN QUERY has been consumed; PLAN is expected.
 */
final class ExplainQuery implements StateInterface
{
    public function __construct(
        /** Offset of the EXPLAIN keyword. */
        public int $start,
        /** Offset just after QUERY. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Plan) {
            throw StateMachine::unexpected($token);
        }

        return new ExplainPlan($this->start, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
