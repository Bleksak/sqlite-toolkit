<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ForeignKeyTableConstraint extends
    AbstractAstNode implements TableConstraintInterface
{
    /**
     * @param list<Name> $columns
     * @param list<Name>|null $refColumns
     */
    public function __construct(
        public array $columns,
        public Name $table,
        public ?Name $db,
        public ?array $refColumns,
        public ?Name $match,
        public ?ForeignKeyAction $onDelete,
        public ?ForeignKeyAction $onUpdate,
        public bool $deferrable,
        public bool $initiallyDeferred,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
