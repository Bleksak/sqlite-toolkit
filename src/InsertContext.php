<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Insert;
use Bleksak\SqliteParser\Ast\InsertSourceInterface;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\Upsert;

/** @internal */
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
