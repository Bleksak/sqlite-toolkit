<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT has been consumed; the first select-list item is
 * expected.
 */
final class SelectCoreStart implements StateInterface
{
    public function __construct(
        public TemporaryAstNode $node,
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token, StateMachine $machine): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Integer => $this->integer($token),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(): StatementInterface
    {
        throw StateMachine::incomplete($this->end);
    }

    private function integer(Token $token): SelectItemInteger
    {
        $this->node->children[] = $token;

        return new SelectItemInteger($this->node, $this->start, $token->end);
    }
}
