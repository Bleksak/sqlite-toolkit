<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;

final readonly class BinaryExpr extends AbstractExpr
{
    public function __construct(
        public BinaryOperator $op,
        public AbstractExpr $left,
        public AbstractExpr $right,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        BinaryOperator $op,
        string|int|float|AbstractExpr $left,
        string|int|float|AbstractExpr $right,
    ): self {
        return new self(
            op: $op,
            left: Coerce::expr($left),
            right: Coerce::expr($right),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function precedence(): Precedence
    {
        return match ($this->op) {
            BinaryOperator::Or => Precedence::Or,
            BinaryOperator::And => Precedence::And,
            BinaryOperator::Equal,
            BinaryOperator::NotEqual,
                => Precedence::Equality,
            BinaryOperator::Less,
            BinaryOperator::LessEqual,
            BinaryOperator::Greater,
            BinaryOperator::GreaterEqual,
                => Precedence::Comparison,
            BinaryOperator::BitAnd,
            BinaryOperator::BitOr,
            BinaryOperator::ShiftLeft,
            BinaryOperator::ShiftRight,
                => Precedence::Bitwise,
            BinaryOperator::Plus, BinaryOperator::Minus => Precedence::Additive,
            BinaryOperator::Multiply,
            BinaryOperator::Divide,
            BinaryOperator::Modulo,
                => Precedence::Multiplicative,
            BinaryOperator::Concat,
            BinaryOperator::Arrow,
            BinaryOperator::ArrowArrow,
                => Precedence::Concat,
        };
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->operand($this->left, $indent),
                $this->part(\strtoupper($this->op->value), $indent),
                $this->operand($this->right, $indent, right: true),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
