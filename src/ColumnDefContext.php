<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\ColumnConstraintInterface;
use Bleksak\SqliteToolkit\Ast\ColumnDef;
use Bleksak\SqliteToolkit\Ast\ConstraintNamed;
use Bleksak\SqliteToolkit\Ast\ForeignKeyColumnConstraint;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\TypeName;

final class ColumnDefContext
{
    public TypeName $type;

    /** @var list<ColumnConstraintInterface> */
    public array $constraints = [];

    public ?Name $constraintName = null;

    public function __construct(
        public Name $name,
        public ParameterNumbering $numbering,
    ) {}

    public function add(ColumnConstraintInterface $constraint): void
    {
        $name = $this->constraintName;
        $this->constraintName = null;

        $this->constraints[] = $name === null
            ? $constraint
            : new ConstraintNamed(
                name: $name,
                constraint: $constraint,
                start: $name->start,
                end: $constraint->end,
            );
    }

    public function defer(
        bool $deferrable,
        bool $initiallyDeferred,
        int $end,
    ): void {
        $last = \array_pop($this->constraints);

        if (!$last instanceof ForeignKeyColumnConstraint) {
            if ($last !== null) {
                $this->constraints[] = $last;
            }

            return;
        }

        $this->constraints[] = new ForeignKeyColumnConstraint(
            table: $last->table,
            db: $last->db,
            refColumns: $last->refColumns,
            match: $last->match,
            onDelete: $last->onDelete,
            onUpdate: $last->onUpdate,
            deferrable: $deferrable,
            initiallyDeferred: $initiallyDeferred,
            start: $last->start,
            end: $end,
        );
    }

    public function toColumnDef(int $end): ColumnDef
    {
        return new ColumnDef(
            name: $this->name,
            type: $this->type,
            constraints: $this->constraints,
            start: $this->name->start,
            end: $end,
        );
    }
}
