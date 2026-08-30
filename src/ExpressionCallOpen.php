<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\Distinct;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCallOpen implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public CallFrame $frame,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_RIGHT_PAREN => ExpressionCall::close(
                $this->stack,
                $this->frame,
                $kind,
                $text,
                $start,
                $end,
            ),
            Token::KIND_STAR => $this->star($kind, $text, $start, $end),
            Token::KIND_DISTINCT => $this->modifier(
                Distinct::Distinct,
                $kind,
                $text,
                $start,
                $end,
            ),
            Token::KIND_ALL => $this->modifier(
                Distinct::All,
                $kind,
                $text,
                $start,
                $end,
            ),
            Token::KIND_ORDER => new ExpressionCallOrder(
                $this->stack,
                $this->frame,
                $end,
            ),
            default => ExpressionState::operand($this->stack, $this->end)->next(
                $kind,
                $text,
                $start,
                $end,
            ),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function star(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ExpressionCallStar {
        $this->frame->call->star = true;

        return new ExpressionCallStar($this->stack, $this->frame, $end);
    }

    private function modifier(
        Distinct $distinct,
        int $kind,
        string $text,
        int $start,
        int $end,
    ): self {
        $this->frame->call->distinct = $distinct;

        return new self($this->stack, $this->frame, $end);
    }
}
