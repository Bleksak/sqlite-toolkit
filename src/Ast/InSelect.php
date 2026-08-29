<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InSelect extends AbstractAstNode implements InRhsInterface
{
    public function __construct(
        public Select $select,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(Select $select): self
    {
        return new self(select: $select, start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->parens($this->part($this->select, $indent), $indent);
    }
}
