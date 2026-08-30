<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Call;
use Bleksak\SqliteToolkit\Ast\WindowRef;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCallOver implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Call $call,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_LEFT_PAREN) {
            return new WindowSpecStart(
                new ExpressionCallOverHost($this->stack, $this->call),
                new WindowSpecContext($start, $this->stack->numbering),
            );
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new ExpressionCallClosed($this->stack, $this->call)->withWindow(
            new WindowRef(
                spec: null,
                name: ExpressionPath::name($kind, $text, $start, $end),
                start: $start,
                end: $end,
            ),
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->call->end);
    }
}
