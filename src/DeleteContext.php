<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\SelectItem;

/** @internal */
final class DeleteContext
{
    public TargetTableContext $target;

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

    public function toDelete(int $end): Delete
    {
        return new Delete(
            ctes: $this->ctes,
            table: $this->target->table,
            db: $this->target->db,
            alias: $this->target->alias,
            indexHint: $this->target->indexHint,
            where: $this->where,
            returning: $this->returning,
            start: $this->start,
            end: $end,
        );
    }
}
