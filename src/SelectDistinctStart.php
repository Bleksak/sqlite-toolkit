<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT and DISTINCT have been consumed; the first
 * select-list item is expected.
 */
final class SelectDistinctStart implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after DISTINCT. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return SelectItemHost::begin($this->context, $this->end)->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
