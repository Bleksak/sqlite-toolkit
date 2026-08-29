<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class BetweenExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $expr,
        public AbstractExpr $low,
        public AbstractExpr $high,
        public bool $not,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|int|float|AbstractExpr $expr,
        string|int|float|AbstractExpr $low,
        string|int|float|AbstractExpr $high,
        bool $not = false,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            low: Coerce::expr($low),
            high: Coerce::expr($high),
            not: $not,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function precedence(): Precedence
    {
        return Precedence::Equality;
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $parts = [$this->operand($this->expr, $indent)];

        if ($this->not) {
            $parts[] = 'NOT';
        }

        $parts[] = 'BETWEEN';
        $parts[] = $this->operand($this->low, $indent, right: true);
        $parts[] = 'AND';
        $parts[] = $this->operand($this->high, $indent, right: true);

        return \implode(' ', \array_filter(
            $parts,
            static fn(string $p): bool => $p !== '',
        ));
    }
}
