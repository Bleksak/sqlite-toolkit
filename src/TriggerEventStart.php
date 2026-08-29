<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Lexer\Token;

final class TriggerEventStart implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_UPDATE) {
            return new TriggerUpdateEvent($this->trigger, $end, $start);
        }

        $kind = match ($kind) {
            Token::KIND_INSERT => TriggerEventKind::Insert,
            Token::KIND_DELETE => TriggerEventKind::Delete,
            default => throw ParseError::unexpected($text, $start),
        };

        $this->trigger->event = new TriggerEvent(
            kind: $kind,
            columns: [],
            start: $start,
            end: $end,
        );

        return new TriggerOn($this->trigger, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
