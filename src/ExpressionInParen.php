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
        /** The right-hand side being read. */
        public InListFrame $frame,
        /** Offset just after the opening parenthesis. */
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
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
            return NestedSelect::begin(
                new ExpressionInSelectHost(
                    $this->stack,
                    $this->host,
                    $this->frame->left,
                    $this->frame->not,
                ),
                $this->stack->numbering,
            )->next($token);
        }

        return new ExpressionOperand(
            $this->stack,
            $this->host,
            $this->end,
        )->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
