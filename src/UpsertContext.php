<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SortItem;

/**
 * One ON CONFLICT clause as it is being assembled.
 *
 * A group without an explicit "(col, …)" target means "any conflict"
 * and must be the last one, which is how the reference grammar
 * recurses; only a targeted group may be followed by another.
 *
 * @internal
 */
final readonly class UpsertContext
{
    /** @param list<SortItem> $target */
    public function __construct(
        /** Offset of the ON keyword. */
        public int $start,
        /** The conflict target columns; empty when none was given. */
        public array $target = [],
        /** Whether an explicit target was given at all. */
        public bool $targeted = false,
        /** The WHERE of a partial-index target. */
        public ?AbstractExpr $targetWhere = null,
    ) {}

    /** @param list<SortItem> $target */
    public function withTarget(array $target): self
    {
        return new self($this->start, $target, true, $this->targetWhere);
    }

    public function withTargetWhere(AbstractExpr $where): self
    {
        return new self($this->start, $this->target, $this->targeted, $where);
    }
}
