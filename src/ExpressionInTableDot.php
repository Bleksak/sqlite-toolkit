<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionInTableDot implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public AbstractExpr $left,
        public bool $not,
        public Name $db,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        $this->stack->operands[] = ExpressionInTableBuilder::of(
            $this->left,
            $this->not,
            ExpressionPath::name($kind, $text, $start, $end),
            $this->db,
        );

        return ExpressionState::operator($this->stack, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
