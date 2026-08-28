<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The sort list of an ordered aggregate has been consumed; the
 * closing parenthesis of the argument list is expected.
 */
final class ExpressionCallSorted implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The argument list being read. */
        public CallFrame $frame,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return ExpressionCall::close(
            $this->stack,
            $this->host,
            $this->frame,
            $token,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->frame->start);
    }
}
