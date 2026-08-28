<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Ast\ForeignKeyColumnConstraint;
use Bleksak\SqliteParser\Ast\Name;

/**
 * A REFERENCES clause as it is being assembled. The ON INSERT form is
 * accepted and has no effect, so it is read and dropped.
 *
 * @internal
 */
final readonly class ForeignKeyContext
{
    /** @param list<Name> $refColumns */
    public function __construct(
        /** Offset where the clause starts. */
        public int $start,
        /** The referenced table. */
        public Name $table,
        /** Its database, if qualified. */
        public ?Name $db = null,
        /** The referenced columns. */
        public array $refColumns = [],
        /** The MATCH name. */
        public ?Name $match = null,
        public ?ForeignKeyAction $onDelete = null,
        public ?ForeignKeyAction $onUpdate = null,
    ) {}

    /** @param list<Name> $columns */
    public function withColumns(array $columns): self
    {
        return new self(
            $this->start,
            $this->table,
            $this->db,
            $columns,
            $this->match,
            $this->onDelete,
            $this->onUpdate,
        );
    }

    public function withMatch(Name $match): self
    {
        return new self(
            $this->start,
            $this->table,
            $this->db,
            $this->refColumns,
            $match,
            $this->onDelete,
            $this->onUpdate,
        );
    }

    public function withOnDelete(ForeignKeyAction $action): self
    {
        return new self(
            $this->start,
            $this->table,
            $this->db,
            $this->refColumns,
            $this->match,
            $action,
            $this->onUpdate,
        );
    }

    public function withOnUpdate(ForeignKeyAction $action): self
    {
        return new self(
            $this->start,
            $this->table,
            $this->db,
            $this->refColumns,
            $this->match,
            $this->onDelete,
            $action,
        );
    }

    public function toColumnConstraint(int $end): ForeignKeyColumnConstraint
    {
        return new ForeignKeyColumnConstraint(
            table: $this->table,
            db: $this->db,
            refColumns: $this->refColumns,
            match: $this->match,
            onDelete: $this->onDelete,
            onUpdate: $this->onUpdate,
            deferrable: false,
            initiallyDeferred: false,
            start: $this->start,
            end: $end,
        );
    }
}
