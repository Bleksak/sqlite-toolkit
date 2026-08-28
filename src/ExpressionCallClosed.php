<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A function call's argument list is closed; FILTER and OVER may
 * follow, in that order. Anything else settles the call and continues
 * in operator position.
 */
final class ExpressionCallClosed implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The call read so far. */
        public Call $call,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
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

        return $this->settled()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->settled()->build($temporaryAst);
    }

    /** The same call with its FILTER expression attached. */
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

    /** The same call with its OVER clause attached. */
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

    /** The operator-position state this call reaches on its own. */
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
