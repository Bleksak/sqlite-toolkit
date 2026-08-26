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
        string|BinaryOperator $op,
        string|int|float|AbstractExpr $left,
        string|int|float|AbstractExpr $right,
    ): self {
        return new self(
            op: Coerce::enum($op, BinaryOperator::class),
            left: Coerce::expr($left),
            right: Coerce::expr($right),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part($this->left, $indent),
                $this->part(\strtoupper($this->op->value), $indent),
                $this->part($this->right, $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
