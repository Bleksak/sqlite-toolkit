<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;

final readonly class UnaryExpr extends AbstractExpr
{
    public function __construct(
        public UnaryOperator $op,
        public AbstractExpr $operand,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        UnaryOperator $op,
        string|int|float|AbstractExpr $operand,
    ): self {
        return new self(
            op: $op,
            operand: Coerce::expr($operand),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function precedence(): Precedence
    {
        return $this->op === UnaryOperator::Not
            ? Precedence::Not
            : Precedence::Unary;
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $operand = $this->operand($this->operand, $indent);

        if ($this->op === UnaryOperator::Not) {
            return \implode(' ', \array_filter(
                [$this->part('NOT', $indent), $operand],
                static fn(string $p): bool => $p !== '',
            ));
        }

        return $this->op->value . $operand;
    }
}
