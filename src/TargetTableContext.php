<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Ast\Name;

/** @internal */
final readonly class TargetTableContext
{
    public function __construct(
        public Name $table,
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
