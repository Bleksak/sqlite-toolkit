<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Detach extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public AbstractExpr $name,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|int|float|AbstractExpr $name): self
    {
        return new self(name: Coerce::expr($name), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DETACH DATABASE ' . $this->part($this->name, $indent);
    }
}
