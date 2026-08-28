<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The name of a CREATE TRIGGER has been consumed; its timing or
 * its event is expected.
 */
final class CreateTriggerStart implements StateInterface
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $trigger = new TriggerContext($this->context);

        if ($token->kind === TokenKind::Before) {
            $trigger->timing = TriggerTiming::Before;

            return new TriggerEventStart($trigger, $token->end);
        }

        if ($token->kind === TokenKind::After) {
            $trigger->timing = TriggerTiming::After;

            return new TriggerEventStart($trigger, $token->end);
        }

        if ($token->kind === TokenKind::Instead) {
            return new TriggerInstead($trigger, $token->end);
        }

        return new TriggerEventStart($trigger, $this->end)->next(
            $token,
            $temporaryAst,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
