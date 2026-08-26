<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InExpr extends AbstractExpr
{
    public function __construct(
        /** may be a Vector */
        public AbstractExpr $expr,
        public InRhsInterface $rhs,
        public bool $not,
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
                $this->part($this->not ? 'NOT' : '', $indent),
                $this->part('IN', $indent),
                $this->part($this->rhs->toQuery($indent), $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
