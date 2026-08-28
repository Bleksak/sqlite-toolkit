<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\FromSource;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\IndexHint;
use Bleksak\SqliteParser\Ast\Name;

/**
 * One term of a FROM clause as it is being assembled: its source,
 * then in fixed order the alias, the index hint, and the ON or USING
 * of the join that attached it.
 *
 * @internal
 */
final readonly class FromTermContext
{
    public function __construct(
        public FromSource $source,
        /** Offset just after the last consumed token of the term. */
        public int $end,
        public ?Name $alias = null,
        public ?IndexHint $indexHint = null,
        /** The join that attached this term; null for the first one. */
        public ?JoinContext $join = null,
    ) {}

    public function withAlias(Name $alias): self
    {
        return new self(
            $this->source,
            $alias->end,
            $alias,
            $this->indexHint,
            $this->join,
        );
    }

    public function withIndexHint(IndexHint $indexHint): self
    {
        return new self(
            $this->source,
            $indexHint->end,
            $this->alias,
            $indexHint,
            $this->join,
        );
    }

    public function withJoin(JoinContext $join, int $end): self
    {
        return new self(
            $this->source,
            $end,
            $this->alias,
            $this->indexHint,
            $join,
        );
    }

    public function toFromTerm(): FromTerm
    {
        return new FromTerm(
            source: $this->source,
            alias: $this->alias,
            indexHint: $this->indexHint,
            join: $this->join?->toJoin($this->end),
            start: $this->join->start ?? $this->source->start,
            end: $this->end,
        );
    }
}
