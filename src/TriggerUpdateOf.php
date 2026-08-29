<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if (!Token::isName($token->kind)) {
            throw ParseError::unexpected($token);
        }

        return new TriggerUpdateColumn(
            $this->trigger,
            $token->end,
            $this->eventStart,
            [...$this->columns, ExpressionPath::name($token)],
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
