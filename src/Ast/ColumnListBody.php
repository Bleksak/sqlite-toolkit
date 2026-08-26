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
        parent::__construct($start, $end);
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
