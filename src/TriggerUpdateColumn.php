<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\TriggerEvent;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TriggerUpdateColumn implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
        public int $eventStart,
        /** @var list<Name> The columns read so far. */
        public array $columns,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return new TriggerUpdateOf(
                $this->trigger,
                $end,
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
            $kind,
            $text,
            $start,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
