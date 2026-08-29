<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\IsMode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionIsNot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Null => $this->notNull($token),
            TokenKind::Distinct => new ExpressionIsNotDistinct(
                $this->stack,
                $this->host,
                $token->end,
            ),
            default => $this->operand($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }

    private function notNull(Token $token): ExpressionOperator
    {
        $this->stack->pushPostfixIs(IsMode::NotNull, $token->end);

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    private function operand(Token $token): StateInterface
    {
        $this->stack->pushOperator(new PendingIs(IsMode::IsNot));

        return new ExpressionOperand(
            $this->stack,
            $this->host,
            $this->end,
        )->next($token);
    }
}
