<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The database name and the dot of an "IN db.table" right-hand
 * side have been consumed; the table name is expected.
 */
final class ExpressionInTableDot implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The left operand of the IN. */
        public AbstractExpr $left,
        /** Whether the IN is negated. */
        public bool $not,
        /** The database-name token. */
        public Token $db,
        /** Offset just after the dot. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        $this->stack->pushOperand(ExpressionInTableBuilder::of(
            $this->left,
            $this->not,
            $token,
            $this->db,
        ));

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
