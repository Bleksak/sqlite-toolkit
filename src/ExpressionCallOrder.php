<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCallOrder implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public CallFrame $frame,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== Token::KIND_BY) {
            throw ParseError::unexpected($token);
        }

        return SortItemHost::begin(
            new ExpressionCallSortHost($this->stack, $this->frame),
            [],
            $this->stack->numbering,
            $token->end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
