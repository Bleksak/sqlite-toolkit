<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api Two parts of a qualified column reference and the second dot
 * have been consumed; the column name is expected.
 */
final class ExpressionNameDotNameDot implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** The database-name token. */
        public Token $first,
        /** The table-name token. */
        public Token $second,
        /** Offset just after the second dot. */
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

        $this->stack->pushOperand(ExpressionPath::path(
            $this->first,
            $this->second,
            $token,
        ));

        return new ExpressionOperator($this->stack, $this->host, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
