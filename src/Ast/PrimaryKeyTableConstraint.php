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
}
