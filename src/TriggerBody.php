<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TriggerBody implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::End) {
            return new CreateTriggerComplete($this->trigger, $token->end);
        }

        return new TriggerStatement(
            $this->trigger,
            $this->end,
            new TriggerStatementStart($this->trigger, $this->end),
        )->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
