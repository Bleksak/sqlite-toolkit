<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TriggerTable implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_DOT && $this->trigger->onTableDb === null) {
            $this->trigger->onTableDb = $this->name;

            return new TriggerTableDot($this->trigger, $end);
        }

        $this->trigger->onTable = $this->name;

        return TriggerTail::next($this->trigger, $kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
