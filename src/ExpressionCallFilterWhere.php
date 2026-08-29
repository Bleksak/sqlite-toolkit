<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionCallFilterWhere implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Call $call,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_WHERE) {
            throw ParseError::unexpected($text, $start);
        }

        return ExpressionState::operand(
            new ExpressionStack(
                new ExpressionCallFilterHost($this->stack, $this->call),
                $this->stack->numbering,
            ),
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->call->end);
    }
}
