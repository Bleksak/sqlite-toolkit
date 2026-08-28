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
        /** Offset just after the opening parenthesis. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::RightParen => ExpressionCall::close(
                $this->stack,
                $this->host,
                $token,
            ),
            TokenKind::Star => $this->star($token),
            TokenKind::Distinct => $this->modifier(Distinct::Distinct, $token),
            TokenKind::All => $this->modifier(Distinct::All, $token),
            TokenKind::Order => new ExpressionCallOrder(
                $this->stack,
                $this->host,
                $token->end,
            ),
            default => new ExpressionOperand(
                $this->stack,
                $this->host,
                $this->end,
            )->next($token, $temporaryAst),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    private function star(Token $token): ExpressionCallStar
    {
        ExpressionCall::of($this->stack)->star = true;

        return new ExpressionCallStar($this->stack, $this->host, $token->end);
    }

    private function modifier(Distinct $distinct, Token $token): self
    {
        ExpressionCall::of($this->stack)->distinct = $distinct;

        return new self($this->stack, $this->host, $token->end);
    }
}
