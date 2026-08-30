<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Exists;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionExistsClose implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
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

        $this->stack->operands[] = new Exists(
            select: $this->select,
            start: $this->start,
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
