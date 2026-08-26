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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $parts = $this->not ? ['NOT'] : [];
        $parts[] = $this->expr;
        $parts[] = 'BETWEEN';
        $parts[] = $this->low;
        $parts[] = 'AND';
        $parts[] = $this->high;

        return \implode(' ', \array_filter(
            \array_map(fn($p): string => $this->part($p, $indent), $parts),
            static fn(string $p): bool => $p !== '',
        ));
    }
}
