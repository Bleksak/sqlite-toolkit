<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionInParen implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public InListFrame $frame,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_RIGHT_PAREN) {
            $frame = $this->stack->closeFrame(empty: true);

            $this->stack->operands[] = ExpressionFrameBuilder::of($frame, $end);

            return ExpressionState::operator($this->stack, $end);
        }

        if ($kind === Token::KIND_SELECT) {
            return NestedSelect::begin(
                new ExpressionInSelectHost(
                    $this->stack,
                    $this->frame->left,
                    $this->frame->not,
                ),
                $this->stack->numbering,
            )->next($kind, $text, $start, $end);
        }

        return ExpressionState::operand($this->stack, $this->end)->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
