<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TriggerUpdateOf implements StateInterface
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
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new TriggerUpdateColumn(
            $this->trigger,
            $end,
            $this->eventStart,
            [
                ...$this->columns,
                ExpressionPath::name($kind, $text, $start, $end),
            ],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
