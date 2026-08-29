<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CheckConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public AbstractExpr $expr,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|int|float|AbstractExpr $expr): self
    {
        return new self(expr: Coerce::expr($expr), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'CHECK '
        . $this->parens($this->part($this->expr, $indent), $indent);
    }
}
