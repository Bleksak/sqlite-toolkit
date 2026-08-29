<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CompoundSelect extends AbstractAstNode implements
    SelectOpInterface
{
    /** @param list<CompoundTerm> $terms */
    public function __construct(
        public SelectOpInterface $first,
        public array $terms,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param list<CompoundTerm> $terms */
    public static function create(
        SelectOpInterface $first,
        array $terms = [],
    ): self {
        return new self(first: $first, terms: $terms, start: 0, end: 0);
    }

    #[\Override]
    public function columns(): array
    {
        return $this->first->columns();
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [$this->first->toQuery($indent)];
        foreach ($this->terms as $term) {
            $lines[] =
                \strtoupper($term->op->value)
                . "\n"
                . $term->select->toQuery($indent);
        }

        return \implode("\n", $lines);
    }
}
