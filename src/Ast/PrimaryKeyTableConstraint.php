<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class PrimaryKeyTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    /**
     * @param list<SortItem> $columns
     */
    public function __construct(
        public readonly array $columns,
        public readonly bool $autoincrement,
        public readonly ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
