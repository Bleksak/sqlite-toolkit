<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The BEGIN of a trigger body has been consumed, or a statement
 * in it has ended; the next statement or END is expected. Each body
 * statement is terminated by its own semicolon.
 */
final class TriggerBody implements StateInterface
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
        if ($token->kind === TokenKind::End) {
            return new CreateTriggerComplete($this->trigger, $token->end);
        }

        return new TriggerStatement(
            $this->trigger,
            $this->end,
            new TriggerStatementStart($this->trigger, $this->end),
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
