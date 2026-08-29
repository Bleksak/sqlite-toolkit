<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\CaseExpr;

/** @internal */
abstract class AbstractExpressionCase implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public CaseContext $case,
    ) {}

    #[\Override]
    final public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->case->start);
    }

    final protected function end(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): ExpressionOperator {
        $this->stack->operands[] = new CaseExpr(
            operand: $this->case->operand,
            whens: $this->case->whens,
            elseExpr: $this->case->else,
            start: $this->case->start,
            end: $end,
        );

        return ExpressionOperator::of($this->stack, $end);
    }

    final protected function branch(
        ExpressionHostInterface $host,
        int $end,
    ): ExpressionOperand {
        return ExpressionOperand::of(
            new ExpressionStack($host, $this->stack->numbering),
            $end,
        );
    }
}
