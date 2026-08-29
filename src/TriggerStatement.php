<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class TriggerStatement implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
        public StateInterface $inner,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $inner = $this->inner->next($kind, $text, $start, $end);

        if ($kind !== Token::KIND_SEMICOLON) {
            return new self($this->trigger, $end, $inner);
        }

        $statement = $inner->build();

        if (!$statement instanceof StatementInterface) {
            throw new \LogicException(
                'unreachable: a trigger body statement is not a statement',
            );
        }

        $this->trigger->body[] = $statement;

        return new TriggerBody($this->trigger, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
