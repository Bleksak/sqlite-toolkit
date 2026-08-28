<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ColumnConstraintInterface;
use Bleksak\SqliteParser\Ast\ColumnDef;
use Bleksak\SqliteParser\Ast\ConstraintNamed;
use Bleksak\SqliteParser\Ast\ForeignKeyColumnConstraint;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\TypeName;

/**
 * One column definition as it is being assembled: its name, its
 * declared type, and the constraints read after them.
 *
 * @internal
 */
final class ColumnDefContext
{
    /**
     * The declared type. Not nullable and not defaulted: it is
     * read only from states reached after it is set, and PHP will not
     * let it be read before then.
     */
    public TypeName $type;

    /** @var list<ColumnConstraintInterface> */
    public array $constraints = [];

    /** The name of a "CONSTRAINT nm" waiting for its constraint. */
    public ?Name $constraintName = null;

    public function __construct(
        /** The column name. */
        public Name $name,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
    ) {}

    /** Adds a constraint, wrapping it when CONSTRAINT named it. */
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

    /**
     * Applies a deferrability clause to the foreign key it follows.
     * The clause is a constraint entry of its own, not part of the
     * REFERENCES production, but it belongs to that key.
     */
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
