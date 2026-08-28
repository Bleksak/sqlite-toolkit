<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The opening parenthesis of a function call has been consumed.
 * The call may have no arguments, the "count(*)" star form, a
 * DISTINCT or ALL modifier, an ordered aggregate's ORDER BY with no
 * argument at all, or a first argument.
 */
final class ExpressionCallOpen implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The argument list being read. */
        public CallFrame $frame,
        /** Offset just after the opening parenthesis. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::RightParen => ExpressionCall::close(
                $this->stack,
                $this->host,
                $this->frame,
                $token,
            ),
            TokenKind::Star => $this->star($token),
            TokenKind::Distinct => $this->modifier(Distinct::Distinct, $token),
            TokenKind::All => $this->modifier(Distinct::All, $token),
            TokenKind::Order => new ExpressionCallOrder(
                $this->stack,
                $this->host,
                $this->frame,
                $token->end,
            ),
            default => new ExpressionOperand(
                $this->stack,
                $this->host,
                $this->end,
            )->next($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    private function star(Token $token): ExpressionCallStar
    {
        $this->frame->call->star = true;

        return new ExpressionCallStar(
            $this->stack,
            $this->host,
            $this->frame,
            $token->end,
        );
    }

    private function modifier(Distinct $distinct, Token $token): self
    {
        $this->frame->call->distinct = $distinct;

        return new self($this->stack, $this->host, $this->frame, $token->end);
    }
}
