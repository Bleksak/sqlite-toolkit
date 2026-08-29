<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\CompoundTerm;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\SelectOpInterface;

/** @internal */
final readonly class CompoundContext
{
    /** @param list<CompoundTerm> $terms */
    public function __construct(
        public SelectOpInterface $first,
        public array $terms,
        public CompoundOp $op,
        public int $start,
        public int $opStart,
    ) {}

    public function withTerm(SelectOpInterface $body, int $end): self
    {
        return new self(
            $this->first,
            [
                ...$this->terms,
                new CompoundTerm(
                    op: $this->op,
                    select: $body,
                    start: $this->opStart,
                    end: $end,
                ),
            ],
            $this->op,
            $this->start,
            $this->opStart,
        );
    }

    public function withOperator(CompoundOp $op, int $opStart): self
    {
        return new self(
            $this->first,
            $this->terms,
            $op,
            $this->start,
            $opStart,
        );
    }

    public function toCompoundSelect(
        SelectOpInterface $body,
        int $end,
    ): CompoundSelect {
        $chain = $this->withTerm($body, $end);

        return new CompoundSelect(
            first: $chain->first,
            terms: $chain->terms,
            start: $this->start,
            end: $end,
        );
    }
}
