<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionCallClosed implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public Call $call,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            $token->kind === TokenKind::Filter
            && $this->call->filter === null
        ) {
            return new ExpressionCallFilter(
                $this->stack,
                $this->host,
                $this->call,
            );
        }

        if ($token->kind === TokenKind::Over && $this->call->window === null) {
            return new ExpressionCallOver(
                $this->stack,
                $this->host,
                $this->call,
            );
        }

        return $this->settled()->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled()->build();
    }

    public function withFilter(AbstractExpr $filter, int $end): self
    {
        return new self(
            $this->stack,
            $this->host,
            new Call(
                name: $this->call->name,
                args: $this->call->args,
                star: $this->call->star,
                distinct: $this->call->distinct,
                orderBy: $this->call->orderBy,
                filter: $filter,
                window: $this->call->window,
                start: $this->call->start,
                end: $end,
            ),
        );
    }

    public function withWindow(WindowRef $window, int $end): self
    {
        return new self(
            $this->stack,
            $this->host,
            new Call(
                name: $this->call->name,
                args: $this->call->args,
                star: $this->call->star,
                distinct: $this->call->distinct,
                orderBy: $this->call->orderBy,
                filter: $this->call->filter,
                window: $window,
                start: $this->call->start,
                end: $end,
            ),
        );
    }

    private function settled(): ExpressionOperator
    {
        $this->stack->pushOperand($this->call);

        return new ExpressionOperator(
            $this->stack,
            $this->host,
            $this->call->end,
        );
    }
}
