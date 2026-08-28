<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The opening parenthesis of a FILTER has been consumed; WHERE
 * is expected.
 */
final class ExpressionCallFilterWhere implements StateInterface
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
        if ($token->kind !== TokenKind::Where) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionOperand(
            new ExpressionStack($this->stack->numbering),
            new ExpressionCallFilterHost(
                $this->stack,
                $this->host,
                $this->call,
            ),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->call->end);
    }
}
