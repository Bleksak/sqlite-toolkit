<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCallStar implements StateInterface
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
        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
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
        throw ParseError::incomplete($this->end);
    }
}
