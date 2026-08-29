<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TriggerTable implements StateInterface
{
    public function __construct(
        public TriggerContext $trigger,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            $token->kind === TokenKind::Dot
            && $this->trigger->onTableDb === null
        ) {
            $this->trigger->onTableDb = $this->name;

            return new TriggerTableDot($this->trigger, $token->end);
        }

        $this->trigger->onTable = $this->name;

        return TriggerTail::next($this->trigger, $token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
