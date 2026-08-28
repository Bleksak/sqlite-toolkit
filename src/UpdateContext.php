<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\Update;

/**
 * The clauses of an UPDATE accumulated so far.
 *
 * @internal
 */
final class UpdateContext
{
    public ?ConflictPolicy $policy = null;

    public ?TargetTableContext $target = null;

    /** @var list<SetItem> */
    public array $sets = [];

    /** @var list<FromTermContext> */
    public array $from = [];

    public ?AbstractExpr $where = null;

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

    public function toUpdate(int $end): Update
    {
        $target = Invariant::present($this->target, 'the UPDATE target');

        $from = [];

        foreach ($this->from as $term) {
            $from[] = $term->toFromTerm();
        }

        return new Update(
            ctes: $this->ctes,
            table: $target->table,
            db: $target->db,
            alias: $target->alias,
            policy: $this->policy,
            indexHint: $target->indexHint,
            sets: $this->sets,
            from: $from,
            where: $this->where,
            returning: $this->returning,
            start: $this->start,
            end: $end,
        );
    }
}
