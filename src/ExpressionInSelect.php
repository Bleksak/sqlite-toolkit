<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\InExpr;
use Bleksak\SqliteToolkit\Ast\InSelect;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExpressionInSelect implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public AbstractExpr $left,
        public bool $not,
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

        $this->stack->operands[] = new InExpr(
            expr: $this->left,
            rhs: new InSelect(
                select: $this->select,
                start: $frame->start,
                end: $end,
            ),
            not: $this->not,
            start: $this->left->start,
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
