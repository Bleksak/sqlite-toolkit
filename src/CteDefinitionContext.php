<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;

/** @internal */
final readonly class CteDefinitionContext
{
    /** @param list<Name> $columns */
    public function __construct(
        public Name $name,
        public array $columns = [],
        public CteMaterialized $materialized = CteMaterialized::Any,
    ) {}

    public function withColumn(Name $column): self
    {
        return new self(
            $this->name,
            [...$this->columns, $column],
            $this->materialized,
        );
    }

    public function withMaterialized(CteMaterialized $materialized): self
    {
        return new self($this->name, $this->columns, $materialized);
    }

    public function toCte(Select $select, int $end): Cte
    {
        return new Cte(
            name: $this->name,
            columns: $this->columns,
            materialized: $this->materialized,
            select: $select,
            start: $this->name->start,
            end: $end,
        );
    }
}
