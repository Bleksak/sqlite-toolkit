<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Ast\Enum\LikeOp;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionNot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $operator = new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->end,
        );

        return match ($token->kind) {
            Token::KIND_NULL => $operator->postfix(IsMode::NotNull, $token),
            Token::KIND_BETWEEN => $operator->between($token, true),
            Token::KIND_IN => $operator->in($token, true),
            Token::KIND_LIKE => $operator->like(LikeOp::Like, $token, true),
            Token::KIND_GLOB => $operator->like(LikeOp::Glob, $token, true),
            Token::KIND_REGEXP => $operator->like(LikeOp::Regexp, $token, true),
            Token::KIND_MATCH => $operator->like(LikeOp::Match, $token, true),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
