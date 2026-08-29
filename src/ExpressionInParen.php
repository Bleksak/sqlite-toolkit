<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExpressionInParen implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public InListFrame $frame,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === Token::KIND_RIGHT_PAREN) {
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

        if ($token->kind === Token::KIND_SELECT) {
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
        throw ParseError::incomplete($this->end);
    }
}
