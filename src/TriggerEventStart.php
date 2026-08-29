<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;
use Bleksak\SqliteParser\Ast\TriggerEvent;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TriggerEventStart implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_UPDATE) {
            return new TriggerUpdateEvent(
                $this->trigger,
                $token->end,
                $token->start,
            );
        }

        $kind = match ($token->kind) {
            Token::KIND_INSERT => TriggerEventKind::Insert,
            Token::KIND_DELETE => TriggerEventKind::Delete,
            default => throw ParseError::unexpected($token),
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
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
