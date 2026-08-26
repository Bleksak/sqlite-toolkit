<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class When extends AbstractAstNode
{
    public function __construct(
        public AbstractExpr $cond,
        public AbstractExpr $result,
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
                $this->part('WHEN', $indent),
                $this->part($this->cond, $indent),
                $this->part('THEN', $indent),
                $this->part($this->result, $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
