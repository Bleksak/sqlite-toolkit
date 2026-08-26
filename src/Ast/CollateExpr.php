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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part($this->expr, $indent),
                $this->part('COLLATE', $indent),
                $this->part($this->collation, $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
