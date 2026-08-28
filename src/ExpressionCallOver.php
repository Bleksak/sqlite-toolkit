<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Call;
use Bleksak\SqliteParser\Ast\WindowRef;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The OVER of a call has been consumed; a window specification
 * or the name of one defined by the select's WINDOW clause is
 * expected.
 */
final class ExpressionCallOver implements StateInterface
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
        if ($token->kind === TokenKind::LeftParen) {
            return new WindowSpecStart(
                new ExpressionCallOverHost(
                    $this->stack,
                    $this->host,
                    $this->call,
                ),
                new WindowSpecContext($token->start, $this->stack->numbering),
            );
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new ExpressionCallClosed(
            $this->stack,
            $this->host,
            $this->call,
        )->withWindow(
            new WindowRef(
                spec: null,
                name: ExpressionPath::name($token),
                start: $token->start,
                end: $token->end,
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
