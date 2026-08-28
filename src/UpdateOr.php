<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The OR of an UPDATE has been consumed; the conflict policy is
 * expected.
 */
final class UpdateOr implements StateInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
        /** Offset just after the last consumed token. */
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

        $this->context->policy = $policy;

        return new TargetTableStart(
            new UpdateTargetHost($this->context),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
