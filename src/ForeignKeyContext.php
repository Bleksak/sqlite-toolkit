<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Ast\ForeignKeyColumnConstraint;
use Bleksak\SqliteParser\Ast\Name;

/** @internal */
final readonly class ForeignKeyContext
{
    /** @param list<Name> $refColumns */
    public function __construct(
        public int $start,
        public Name $table,
        public ?Name $db = null,
        public array $refColumns = [],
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
