<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\CompoundSelect;
use Bleksak\SqliteParser\Ast\CompoundTerm;
use Bleksak\SqliteParser\Ast\Enum\CompoundOp;
use Bleksak\SqliteParser\Ast\SelectOpInterface;

/**
 * A chain of compound selects as it is being assembled: the first
 * query body, the terms already joined to it, and the operator
 * waiting for the body being read now.
 *
 * The chain is flat and left to right — "a UNION b EXCEPT c" is one
 * chain of two terms, not a nested pair.
 *
 * @internal
 */
final readonly class CompoundContext
{
    /** @param list<CompoundTerm> $terms */
    public function __construct(
        /** The first query body of the chain. */
        public SelectOpInterface $first,
        /** The terms already joined to it. */
        public array $terms,
        /** The operator joining the body being read now. */
        public CompoundOp $op,
        /** Offset of the first body. */
        public int $start,
        /** Offset of the pending operator. */
        public int $opStart,
    ) {}

    /** The chain with the body just finished joined to it. */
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

    /** The chain continuing with a new operator. */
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

    /** The CompoundSelect this builds once the last body is in. */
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
