<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TriggerStatement implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
        public StateInterface $inner,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $inner = $this->inner->next($token);

        if ($token->kind !== TokenKind::Semicolon) {
            return new self($this->trigger, $token->end, $inner);
        }

        $statement = $inner->build();

        if (!$statement instanceof StatementInterface) {
            throw new \LogicException(
                'unreachable: a trigger body statement is not a statement',
            );
        }

        $this->trigger->body[] = $statement;

        return new TriggerBody($this->trigger, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
