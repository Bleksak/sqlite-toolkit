<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CollateExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $expr,
        public Name $collation,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|int|float|AbstractExpr $expr,
        string|Name $collation,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            collation: Coerce::name($collation),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function precedence(): Precedence
    {
        return Precedence::Collate;
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->operand($this->expr, $indent),
                $this->part('COLLATE', $indent),
                $this->part($this->collation, $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
