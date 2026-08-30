<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\CaseExpr;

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
    ): ExpressionState {
        $this->stack->operands[] = new CaseExpr(
            operand: $this->case->operand,
            whens: $this->case->whens,
            elseExpr: $this->case->else,
            start: $this->case->start,
            end: $end,
        );

        return ExpressionState::operator($this->stack, $end);
    }

    final protected function branch(
        ExpressionHostInterface $host,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack($host, $this->stack->numbering),
            $end,
        );
    }
}
