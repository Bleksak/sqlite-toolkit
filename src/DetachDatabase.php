<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api DETACH DATABASE has been consumed; the schema expression is
 * expected.
 */
final class DetachDatabase implements StateInterface
{
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return DetachHost::begin($this->start, $this->end)->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
