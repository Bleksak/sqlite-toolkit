<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Cte;

/**
 * A WITH clause as it is being assembled: whether it is recursive,
 * and the definitions closed so far. The definition being read is
 * carried by the states reading it, so its parts are never missing.
 *
 * @internal
 */
final readonly class CteContext
{
    /** @param list<Cte> $ctes */
    public function __construct(
        /** Offset of the WITH keyword. */
        public int $start,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Whether WITH RECURSIVE was given. */
        public bool $recursive = false,
        /** The definitions closed so far. */
        public array $ctes = [],
    ) {}

    public function recursive(): self
    {
        return new self($this->start, $this->numbering, true, $this->ctes);
    }

    /** The clause with the definition just read closed. */
    public function withDefinition(Cte $cte): self
    {
        return new self($this->start, $this->numbering, $this->recursive, [
            ...$this->ctes,
            $cte,
        ]);
    }
}
