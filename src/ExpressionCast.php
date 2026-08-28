<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api CAST has been consumed; its opening parenthesis is expected.
 */
final class ExpressionCast implements StateInterface
{
    public function __construct(
        /** The stacks of the expression the CAST is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset of the CAST keyword. */
        public int $start,
        /** Offset just after CAST. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::LeftParen) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack($this->stack->numbering),
            new ExpressionCastHost($this->stack, $this->host, $this->start),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
