<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\SelectItem;

/**
 * The clauses of a DELETE accumulated so far.
 *
 * @internal
 */
final class DeleteContext
{
    public ?TargetTableContext $target = null;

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

    public function toDelete(int $end): Delete
    {
        $target = Invariant::present($this->target, 'the DELETE target');

        return new Delete(
            ctes: $this->ctes,
            table: $target->table,
            db: $target->db,
            alias: $target->alias,
            indexHint: $target->indexHint,
            where: $this->where,
            returning: $this->returning,
            start: $this->start,
            end: $end,
        );
    }
}
