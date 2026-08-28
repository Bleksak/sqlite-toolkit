<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\CaseExpr;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state inside a CASE expression. The branches are read on their
 * own stacks; the enclosing expression only receives the finished
 * CaseExpr, when END arrives.
 *
 * @internal
 */
abstract class AbstractExpressionCase implements StateInterface
{
    public function __construct(
        /** The stacks of the expression the CASE is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** The CASE read so far. */
        public CaseContext $case,
    ) {}

    #[\Override]
    final public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->case->start);
    }

    /** Pushes the finished CaseExpr and returns to operator position. */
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

    /** Begins a branch expression, which $host receives. */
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
