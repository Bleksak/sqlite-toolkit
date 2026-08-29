<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Lexer\Token;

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
