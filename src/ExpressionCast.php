<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCast implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack(
                new ExpressionCastHost($this->stack, $this->start),
                $this->stack->numbering,
            ),
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
