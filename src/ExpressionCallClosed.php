<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Lexer\Token;

final class ExpressionCallClosed implements StateInterface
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
        if ($kind === Token::KIND_FILTER && $this->call->filter === null) {
            return new ExpressionCallFilter($this->stack, $this->call);
        }

        if ($kind === Token::KIND_OVER && $this->call->window === null) {
            return new ExpressionCallOver($this->stack, $this->call);
        }

        return $this->settled()->next($kind, $text, $start, $end);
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
        $this->stack->operands[] = $this->call;

        return ExpressionOperator::of($this->stack, $this->call->end);
    }
}
