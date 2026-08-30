<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCastValue implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_AS) {
            throw ParseError::unexpected($text, $start);
        }

        return new TypeNameStart(
            new ExpressionCastTypeHost($this->stack, $this->start, $this->expr),
            new TypeNameContext($end, end: $end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->expr->end);
    }
}
