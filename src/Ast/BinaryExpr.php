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
        $this->start = $start;
        $this->end = $end;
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
        return $this->op->precedence();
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
