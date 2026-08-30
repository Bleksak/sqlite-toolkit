<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\TriggerTiming;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateTriggerStart implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $trigger = new TriggerContext($this->context);

        if ($kind === Token::KIND_BEFORE) {
            $trigger->timing = TriggerTiming::Before;

            return new TriggerEventStart($trigger, $end);
        }

        if ($kind === Token::KIND_AFTER) {
            $trigger->timing = TriggerTiming::After;

            return new TriggerEventStart($trigger, $end);
        }

        if ($kind === Token::KIND_INSTEAD) {
            return new TriggerInstead($trigger, $end);
        }

        return new TriggerEventStart($trigger, $this->end)->next(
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
