<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Enum\JoinType;
use Bleksak\SqliteParser\Ast\Join;
use Bleksak\SqliteParser\Ast\Name;

/**
 * The join that attaches a from-term to the one before it. The
 * operator is read before the term, its ON or USING condition after,
 * so the join is only complete once the term is.
 *
 * @internal
 */
final readonly class JoinContext
{
    /** @param list<Name> $using */
    public function __construct(
        public JoinType $type,
        /** Offset of the first word of the join operator. */
        public int $start,
        /** Whether the operator carried NATURAL. */
        public bool $natural = false,
        public ?AbstractExpr $on = null,
        public array $using = [],
    ) {}

    public function withOn(AbstractExpr $on): self
    {
        return new self(
            $this->type,
            $this->start,
            $this->natural,
            $on,
            $this->using,
        );
    }

    /** @param list<Name> $using */
    public function withUsing(array $using): self
    {
        return new self(
            $this->type,
            $this->start,
            $this->natural,
            $this->on,
            $using,
        );
    }

    public function toJoin(int $end): Join
    {
        return new Join(
            type: $this->type,
            on: $this->on,
            using: $this->using,
            start: $this->start,
            end: $end,
        );
    }
}
