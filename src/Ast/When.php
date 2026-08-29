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
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|int|float|AbstractExpr $cond,
        string|int|float|AbstractExpr $result,
    ): self {
        return new self(
            cond: Coerce::expr($cond),
            result: Coerce::expr($result),
            start: 0,
            end: 0,
        );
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
