<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\CaseExpr;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
abstract class AbstractExpressionCase implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public CaseContext $case,
    ) {}

    #[\Override]
    final public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->case->start);
    }

    final protected function end(Token $token): ExpressionOperator
    {
        $this->stack->pushOperand(new CaseExpr(
            operand: $this->case->operand,
            whens: $this->case->whens,
            elseExpr: $this->case->else,
            start: $this->case->start,
            end: $token->end,
        ));

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    final protected function branch(
        ExpressionHostInterface $host,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($this->stack->numbering),
            $host,
            $end,
        );
    }
}
