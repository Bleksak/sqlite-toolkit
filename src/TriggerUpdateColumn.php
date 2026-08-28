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
 * @api A column of an UPDATE OF trigger event has been consumed; the
 * comma before the next one or the rest of the trigger is expected.
 */
final class TriggerUpdateColumn implements StateInterface
{
    public function __construct(
        /** The trigger read so far. */
        public TriggerContext $trigger,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset of the UPDATE keyword. */
        public int $eventStart,
        /** @var list<Name> The columns read so far. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return new TriggerUpdateOf(
                $this->trigger,
                $token->end,
                $this->eventStart,
                $this->columns,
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
