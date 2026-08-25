<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class ForeignKeyTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    /**
     * @param list<Name> $columns
     * @param list<Name>|null $refColumns
     */
    public function __construct(
        public readonly array $columns,
        public readonly Name $table,
        public readonly ?Name $db,
        public readonly ?array $refColumns,
        public readonly ?Name $match,
        public readonly ?ForeignKeyAction $onDelete,
        public readonly ?ForeignKeyAction $onUpdate,
        public readonly bool $deferrable,
        public readonly bool $initiallyDeferred,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
