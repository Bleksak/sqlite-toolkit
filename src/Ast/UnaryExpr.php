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
        parent::__construct($start, $end);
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
    public function toQuery(string $indent = '    '): string
    {
        if ($this->op === UnaryOperator::Not) {
            return \implode(' ', \array_filter(
                [
                    $this->part('NOT', $indent),
                    $this->part($this->operand, $indent),
                ],
                static fn(string $p): bool => $p !== '',
            ));
        }

        return $this->op->value . $this->part($this->operand, $indent);
    }
}
