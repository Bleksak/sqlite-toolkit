<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Enum\JoinType;
use Bleksak\SqliteToolkit\Ast\Join;
use Bleksak\SqliteToolkit\Ast\Name;

final readonly class JoinContext
{
    /** @param list<Name> $using */
    public function __construct(
        public JoinType $type,
        public int $start,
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
