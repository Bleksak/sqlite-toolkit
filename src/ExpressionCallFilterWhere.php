<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Call;
use Bleksak\SqliteToolkit\Lexer\Token;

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
