<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        $lines = [];
        $defs = \array_map(
            static fn(ColumnDef|TableConstraintInterface $def): string => $def->render(
                $f,
            ),
            [...$this->columns, ...$this->constraints],
        );
        if ($defs !== []) {
            $lines[] = $f->parens(\implode(",\n", $defs));
        }
        if ($this->options !== []) {
            $lines[] = \implode(', ', \array_map('strtoupper', $this->options));
        }

        return \implode("\n", $lines);
    }
}
