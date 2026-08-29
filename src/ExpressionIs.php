<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionIs implements StateInterface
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
        return match ($kind) {
            Token::KIND_NULL => $this->isNull($kind, $text, $start, $end),
            Token::KIND_NOT => new ExpressionIsNot($this->stack, $end),
            Token::KIND_DISTINCT => new ExpressionIsDistinct(
                $this->stack,
                $end,
            ),
            default => $this->operand($kind, $text, $start, $end),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function isNull(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ExpressionOperator {
        $this->stack->pushPostfixIs(IsMode::IsNull, $end);

        return new ExpressionOperator($this->stack, $end);
    }

    private function operand(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $this->stack->pushOperator(new PendingIs(IsMode::Is));

        return new ExpressionOperand($this->stack, $this->end)->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }
}
