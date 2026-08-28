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

/**
 * The clauses of an INSERT accumulated so far.
 *
 * @internal
 */
final class InsertContext
{
    public ?ConflictPolicy $policy = null;

    /**
     * The table being inserted into. Not nullable and not defaulted: it is
     * read only from states reached after it is set, and PHP will not
     * let it be read before then.
     */
    public TargetTableContext $target;

    /** @var list<Name> */
    public array $columns = [];

    /**
     * Where the rows come from. Not nullable and not defaulted: it is
     * read only from states reached after it is set, and PHP will not
     * let it be read before then.
     */
    public InsertSourceInterface $source;

    /** @var list<Upsert> */
    public array $upserts = [];

    /** @var list<SelectItem> */
    public array $returning = [];

    /** @param list<Cte> $ctes */
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering = new ParameterNumbering(),
        /** The common table expressions of a leading WITH. */
        public array $ctes = [],
        /** Whether that WITH was recursive. */
        public bool $recursive = false,
        /** Whether the statement is inside a trigger body. */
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
