<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\Subquery;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The select of a scalar subquery has been consumed; its closing
 * parenthesis is expected.
 */
final class ExpressionSubquery implements StateInterface
{
    public function __construct(
        /** The stacks of the expression the subquery is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** The subquery's select. */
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

        $this->stack->pushOperand(new Subquery(
            select: $this->select,
            start: $frame->start,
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
