<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Cte;

/** @internal */
final readonly class CteContext
{
    /** @param list<Cte> $ctes */
    public function __construct(
        public int $start,
        public ParameterNumbering $numbering,
        public bool $recursive = false,
        public array $ctes = [],
    ) {}

    public function recursive(): self
    {
        return new self($this->start, $this->numbering, true, $this->ctes);
    }

    public function withDefinition(Cte $cte): self
    {
        return new self($this->start, $this->numbering, $this->recursive, [
            ...$this->ctes,
            $cte,
        ]);
    }
}
