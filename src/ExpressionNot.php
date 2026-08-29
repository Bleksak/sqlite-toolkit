<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionNot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $operator = ExpressionOperator::of($this->stack, $this->end);

        return match ($kind) {
            Token::KIND_NULL => $operator->postfix(
                IsMode::NotNull,
                $kind,
                $text,
                $start,
                $end,
            ),
            Token::KIND_BETWEEN => $operator->between(
                $kind,
                $text,
                $start,
                $end,
                true,
            ),
            Token::KIND_IN => $operator->in($kind, $text, $start, $end, true),
            Token::KIND_LIKE => $operator->like(
                LikeOp::Like,
                $kind,
                $text,
                $start,
                $end,
                true,
            ),
            Token::KIND_GLOB => $operator->like(
                LikeOp::Glob,
                $kind,
                $text,
                $start,
                $end,
                true,
            ),
            Token::KIND_REGEXP => $operator->like(
                LikeOp::Regexp,
                $kind,
                $text,
                $start,
                $end,
                true,
            ),
            Token::KIND_MATCH => $operator->like(
                LikeOp::Match,
                $kind,
                $text,
                $start,
                $end,
                true,
            ),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
