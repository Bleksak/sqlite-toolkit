<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\TriggerTiming;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class CreateTriggerStart implements StateInterface
{
    public function __construct(
        public CreateContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $trigger = new TriggerContext($this->context);

        if ($token->kind === Token::KIND_BEFORE) {
            $trigger->timing = TriggerTiming::Before;

            return new TriggerEventStart($trigger, $token->end);
        }

        if ($token->kind === Token::KIND_AFTER) {
            $trigger->timing = TriggerTiming::After;

            return new TriggerEventStart($trigger, $token->end);
        }

        if ($token->kind === Token::KIND_INSTEAD) {
            return new TriggerInstead($trigger, $token->end);
        }

        return new TriggerEventStart($trigger, $this->end)->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
