<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The ORDER of an ordered aggregate's argument list has been
 * consumed; BY is expected.
 */
final class ExpressionCallOrder implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The argument list being read. */
        public CallFrame $frame,
        /** Offset just after ORDER. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::By) {
            throw StateMachine::unexpected($token);
        }

        return SortItemHost::begin(
            new ExpressionCallSortHost($this->stack, $this->host, $this->frame),
            [],
            $this->stack->numbering,
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
