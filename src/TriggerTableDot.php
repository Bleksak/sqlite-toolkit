<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The dot of a database-qualified trigger table has been
 * consumed; the table name is expected.
 */
final class TriggerTableDot implements StateInterface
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
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new TriggerTable(
            $this->trigger,
            $token->end,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
