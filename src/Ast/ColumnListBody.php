<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ColumnListBody extends AbstractAstNode implements
    TableBodyInterface
{
    /**
     * @param list<ColumnDef> $columns
     * @param list<TableConstraintInterface> $constraints
     * @param list<string> $options 'strict' | 'without rowid'
     */
    public function __construct(
        public array $columns,
        public array $constraints,
        public array $options,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /**
     * @param list<ColumnDef> $columns
     * @param list<TableConstraintInterface> $constraints
     * @param list<string> $options
     */
    public static function create(
        array $columns = [],
        array $constraints = [],
        array $options = [],
    ): self {
        return new self(
            columns: $columns,
            constraints: $constraints,
            options: $options,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [];
        $defs = \array_map(
            static fn(ColumnDef|TableConstraintInterface $def): string => $def->toQuery(
                $indent,
            ),
            [...$this->columns, ...$this->constraints],
        );
        if ($defs !== []) {
            $lines[] = $this->parens(
                $this->part(\implode(",\n", $defs), $indent),
                $indent,
            );
        }
        if ($this->options !== []) {
            $lines[] = \implode(', ', \array_map('strtoupper', $this->options));
        }

        return \implode("\n", $lines);
    }
}
