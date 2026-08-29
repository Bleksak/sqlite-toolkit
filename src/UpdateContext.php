<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\Update;

/** @internal */
final class UpdateContext
{
    public ?ConflictPolicy $policy = null;

    public TargetTableContext $target;

    /** @var list<SetItem> */
    public array $sets = [];

    /** @var list<FromTermContext> */
    public array $from = [];

    public ?AbstractExpr $where = null;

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

    public function toUpdate(int $end): Update
    {
        $from = [];

        foreach ($this->from as $term) {
            $from[] = $term->toFromTerm();
        }

        return new Update(
            ctes: $this->ctes,
            table: $this->target->table,
            db: $this->target->db,
            alias: $this->target->alias,
            policy: $this->policy,
            indexHint: $this->target->indexHint,
            sets: $this->sets,
            from: $from,
            where: $this->where,
            returning: $this->returning,
            start: $this->start,
            end: $end,
        );
    }
}
