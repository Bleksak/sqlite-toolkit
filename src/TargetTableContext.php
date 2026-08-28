<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Ast\Name;

/**
 * The table a data statement acts on: "nm [DOT nm] [AS nm]" followed
 * by an optional index hint. INSERT, UPDATE and DELETE all name their
 * target this way.
 *
 * @internal
 */
final readonly class TargetTableContext
{
    public function __construct(
        public Name $table,
        /** Offset just after the last consumed token. */
        public int $end,
        public ?Name $db = null,
        public ?Name $alias = null,
        public ?IndexHint $indexHint = null,
    ) {}

    public function withDatabase(Name $table, int $end): self
    {
        return new self($table, $end, $this->table, $this->alias);
    }

    public function withAlias(Name $alias): self
    {
        return new self(
            $this->table,
            $alias->end,
            $this->db,
            $alias,
            $this->indexHint,
        );
    }

    public function withIndexHint(IndexHint $indexHint): self
    {
        return new self(
            $this->table,
            $indexHint->end,
            $this->db,
            $this->alias,
            $indexHint,
        );
    }
}
