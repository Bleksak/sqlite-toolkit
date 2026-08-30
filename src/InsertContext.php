<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\Cte;
use Bleksak\SqliteToolkit\Ast\Insert;
use Bleksak\SqliteToolkit\Ast\InsertSourceInterface;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SelectItem;
use Bleksak\SqliteToolkit\Ast\Upsert;

final class InsertContext
{
    public ?ConflictPolicy $policy = null;

    public TargetTableContext $target;

    /** @var list<Name> */
    public array $columns = [];

    public InsertSourceInterface $source;

    /** @var list<Upsert> */
    public array $upserts = [];

    /** @var list<SelectItem> */
    public array $returning = [];

    /** @param list<Cte> $ctes */
    public function __construct(
        public int $start,
        public ParameterNumbering $numbering = new ParameterNumbering(),
        public array $ctes = [],
        public bool $recursive = false,
        public bool $inTrigger = false,
    ) {}

    public function toInsert(int $end): Insert
    {
        return new Insert(
            ctes: $this->ctes,
            table: $this->target->table,
            db: $this->target->db,
            alias: $this->target->alias,
            policy: $this->policy,
            columns: $this->columns,
            source: $this->source,
            upserts: $this->upserts,
            returning: $this->returning,
            start: $this->start,
            end: $end,
        );
    }
}
