<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCallOpen implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public CallFrame $frame,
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
        throw ParseError::incomplete($this->end);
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
