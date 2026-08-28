<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Cte;
use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\Ast\Name;

/**
 * The WITH clause as it is being assembled: the definitions already
 * closed, and the parts of the one being read.
 *
 * @internal
 */
final readonly class CteContext
{
    /**
     * @param list<Cte> $ctes
     * @param list<Name> $columns
     */
    public function __construct(
        /** Offset of the WITH keyword. */
        public int $start,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** Whether WITH RECURSIVE was given. */
        public bool $recursive = false,
        /** The definitions closed so far. */
        public array $ctes = [],
        /** The name of the definition being read. */
        public ?Name $name = null,
        /** Its column list. */
        public array $columns = [],
        /** Its materialization hint. */
        public CteMaterialized $materialized = CteMaterialized::Any,
    ) {}

    public function recursive(): self
    {
        return new self($this->start, $this->numbering, true, $this->ctes);
    }

    public function withName(Name $name): self
    {
        return new self(
            $this->start,
            $this->numbering,
            $this->recursive,
            $this->ctes,
            $name,
        );
    }

    public function withColumn(Name $column): self
    {
        return new self(
            $this->start,
            $this->numbering,
            $this->recursive,
            $this->ctes,
            $this->name,
            [...$this->columns, $column],
        );
    }

    public function withMaterialized(CteMaterialized $materialized): self
    {
        return new self(
            $this->start,
            $this->numbering,
            $this->recursive,
            $this->ctes,
            $this->name,
            $this->columns,
            $materialized,
        );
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
