<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\InExpr;
use Bleksak\SqliteParser\Ast\InSelect;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The select of an "IN (SELECT …)" has been consumed; its
 * closing parenthesis is expected.
 */
final class ExpressionInSelect implements StateInterface
{
    public function __construct(
        /** The stacks of the expression the IN is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** The left operand of the IN. */
        public AbstractExpr $left,
        /** Whether the IN is negated. */
        public bool $not,
        /** The select. */
        public Select $select,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        $frame = $this->stack->closeFrame(empty: true);

        $this->stack->pushOperand(new InExpr(
            expr: $this->left,
            rhs: new InSelect(
                select: $this->select,
                start: $frame->start,
                end: $token->end,
            ),
            not: $this->not,
            start: $this->left->start,
            end: $token->end,
        ));

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->select->end);
    }
}
