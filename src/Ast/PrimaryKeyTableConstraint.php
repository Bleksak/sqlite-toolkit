<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class PrimaryKeyTableConstraint extends
    AbstractAstNode implements TableConstraintInterface
{
    /**
     * @param list<SortItem> $columns
     */
    public function __construct(
        public array $columns,
        public bool $autoincrement,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $columns = \array_map(
            static fn(SortItem $column): string => $column->render($f),
            $this->columns,
        );
        // AUTOINCREMENT belongs to the key column, inside the parens.
        if ($this->autoincrement) {
            $columns[\count($columns) - 1] .= ' AUTOINCREMENT';
        }

        return $f->inline(
            'PRIMARY KEY',
            '(' . \implode(', ', $columns) . ')',
            $this->onConflict === null
                ? ''
                : 'ON CONFLICT ' . \strtoupper($this->onConflict->kind->value),
        );
    }
}
