<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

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

    /**
     * @param list<string|int|float|AbstractExpr|SortItem> $columns
     */
    public static function create(
        array $columns = [],
        bool $autoincrement = false,
        ConflictPolicy|ConflictPolicyKind|null $onConflict = null,
    ): self {
        return new self(
            columns: Coerce::sortItems($columns),
            autoincrement: $autoincrement,
            onConflict: Coerce::conflictPolicyOrNull($onConflict),
            start: 0,
            end: 0,
        );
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
