<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
    public function toQuery(string $indent = '    '): string
    {
        $columns = \array_map(
            static fn(SortItem $column): string => $column->toQuery($indent),
            $this->columns,
        );
        // AUTOINCREMENT belongs to the key column, inside the parens.
        if ($this->autoincrement) {
            $columns[\count($columns) - 1] .= ' AUTOINCREMENT';
        }

        return \implode(' ', \array_filter(
            [
                $this->part('PRIMARY KEY', $indent),
                $this->part('(' . \implode(', ', $columns) . ')', $indent),
                $this->part(
                    $this->onConflict === null
                        ? ''
                        : 'ON CONFLICT '
                        . \strtoupper($this->onConflict->kind->value),
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
