<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\FromSource;
use Bleksak\SqliteToolkit\Ast\FromTerm;
use Bleksak\SqliteToolkit\Ast\IndexHint;
use Bleksak\SqliteToolkit\Ast\Name;

final readonly class FromTermContext
{
    public function __construct(
        public FromSource $source,
        public int $end,
        public ?Name $alias = null,
        public ?IndexHint $indexHint = null,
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
