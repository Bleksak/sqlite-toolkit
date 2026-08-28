<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The opening parenthesis of an IN right-hand side has been
 * consumed. An immediate closing parenthesis is the empty list —
 * "x IN ()" is false, "x NOT IN ()" true — and the list is kept as
 * written; anything else starts the first list item.
 */
final class ExpressionInParen implements StateInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset just after the opening parenthesis. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::RightParen) {
            $frame = $this->stack->closeFrame(empty: true);

            $this->stack->pushOperand(ExpressionFrameBuilder::of(
                $frame,
                $token->end,
            ));

            return new ExpressionOperator(
                $this->stack,
                $this->host,
                $token->end,
            );
        }

        if ($token->kind === TokenKind::Select) {
            $frame = $this->stack->currentFrame();
            $left = Invariant::present($frame->inLeft, 'the IN operand');

            return NestedSelect::begin(
                new ExpressionInSelectHost(
                    $this->stack,
                    $this->host,
                    $left,
                    $frame->inNot,
                ),
                $this->stack->numbering,
            )->next($token, $temporaryAst);
        }

        return new ExpressionOperand(
            $this->stack,
            $this->host,
            $this->end,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
