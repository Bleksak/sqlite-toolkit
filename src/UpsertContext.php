<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SortItem;

/** @internal */
final readonly class UpsertContext
{
    /** @param list<SortItem> $target */
    public function __construct(
        public int $start,
        public array $target = [],
        public bool $targeted = false,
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
