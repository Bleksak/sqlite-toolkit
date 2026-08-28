<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api FOR EACH has been consumed; ROW is expected.
 */
final class TriggerForEach implements StateInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Row) {
            throw StateMachine::unexpected($token);
        }

        $this->trigger->forEachRow = true;

        return new TriggerRow($this->trigger, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
