<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Enum\IsMode;
use Bleksak\SqliteToolkit\Ast\Enum\LikeOp;
use Bleksak\SqliteToolkit\Lexer\Token;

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
        $operator = ExpressionState::operator($this->stack, $this->end);

        return match ($kind) {
            Token::KIND_NULL => $operator->postfix(IsMode::NotNull, $end),
            Token::KIND_BETWEEN => $operator->between($end, true),
            Token::KIND_IN => $operator->in($end, true),
            Token::KIND_LIKE => $operator->like(LikeOp::Like, $end, true),
            Token::KIND_GLOB => $operator->like(LikeOp::Glob, $end, true),
            Token::KIND_REGEXP => $operator->like(LikeOp::Regexp, $end, true),
            Token::KIND_MATCH => $operator->like(LikeOp::Match, $end, true),
            default => throw ParseError::unexpected($text, $start),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
