<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Cast;
use Bleksak\SqliteToolkit\Ast\TypeName;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionCastType implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
        public AbstractExpr $expr,
        public TypeName $type,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        $this->stack->operands[] = new Cast(
            expr: $this->expr,
            type: $this->type,
            start: $this->start,
            end: $end,
        );

        return ExpressionState::operator($this->stack, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->type->end);
    }
}
