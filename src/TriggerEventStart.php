<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The timing of a trigger has been consumed; its event is
 * expected.
 */
final class TriggerEventStart implements StateInterface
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
        if ($token->kind === TokenKind::Update) {
            return new TriggerUpdateEvent(
                $this->trigger,
                $token->end,
                $token->start,
            );
        }

        $kind = match ($token->kind) {
            TokenKind::Insert => TriggerEventKind::Insert,
            TokenKind::Delete => TriggerEventKind::Delete,
            default => throw StateMachine::unexpected($token),
        };

        $this->trigger->event = new TriggerEvent(
            kind: $kind,
            columns: [],
            start: $token->start,
            end: $token->end,
        );

        return new TriggerOn($this->trigger, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
