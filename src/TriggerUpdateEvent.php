<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The UPDATE of a trigger event has been consumed; its OF column
 * list may follow.
 */
final class TriggerUpdateEvent implements StateInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset of the UPDATE keyword. */
        public int $eventStart,
        /** @var list<Name> The columns of an UPDATE OF. */
        public array $columns = [],
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Of) {
            return new TriggerUpdateOf(
                $this->trigger,
                $token->end,
                $this->eventStart,
                [],
            );
        }

        $this->trigger->event = new TriggerEvent(
            kind: TriggerEventKind::Update,
            columns: $this->columns,
            start: $this->eventStart,
            end: $this->end,
        );

        return new TriggerOn($this->trigger, $this->end)->next(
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
