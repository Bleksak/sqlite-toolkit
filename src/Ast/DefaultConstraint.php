<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DefaultConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public AbstractExpr $value,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|int|float|AbstractExpr $value): self
    {
        return new self(value: Coerce::expr($value), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DEFAULT '
        . $this->parens($this->part($this->value, $indent), $indent);
    }
}
