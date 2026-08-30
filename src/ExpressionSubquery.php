<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\Subquery;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionSubquery implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public Select $select,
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

        $frame = $this->stack->closeFrame(empty: true);

        $this->stack->operands[] = new Subquery(
            select: $this->select,
            start: $frame->start,
            end: $end,
        );

        return ExpressionState::operator($this->stack, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->select->end);
    }
}
