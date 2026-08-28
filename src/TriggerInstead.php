<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The INSTEAD of an INSTEAD OF trigger has been consumed; OF is
 * expected.
 */
final class TriggerInstead implements StateInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Of) {
            throw StateMachine::unexpected($token);
        }

        $this->trigger->timing = TriggerTiming::InsteadOf;

        return new TriggerEventStart($this->trigger, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
