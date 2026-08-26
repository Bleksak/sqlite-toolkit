<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class GeneratedColumnConstraint extends
    AbstractAstNode implements ColumnConstraintInterface
{
    public function __construct(
        public AbstractExpr $expr,
        /** true = STORED, false = VIRTUAL. */
        public bool $stored,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|int|float|AbstractExpr $expr,
        bool $stored = false,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            stored: $stored,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $out =
            'GENERATED ALWAYS AS '
            . $this->parens($this->part($this->expr, $indent), $indent);

        return $this->stored ? $out . ' STORED' : $out;
    }
}
