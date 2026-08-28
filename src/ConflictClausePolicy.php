<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api ON CONFLICT has been consumed; the policy is expected.
 */
final class ConflictClausePolicy implements StateInterface
{
    public function __construct(
        /** Where the finished clause goes. */
        public ConflictClauseHostInterface $host,
        /** Offset just after CONFLICT. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $policy = ConflictPolicyWord::of($token);

        if ($policy === null) {
            throw StateMachine::unexpected($token);
        }

        return $this->host->completeConflictClause($policy, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
