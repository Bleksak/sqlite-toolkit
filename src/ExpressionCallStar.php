<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCallStar implements StateInterface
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
        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return ExpressionCall::close(
            $this->stack,
            $this->frame,
            $kind,
            $text,
            $start,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
