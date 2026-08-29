<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class ExpressionCallSortHost implements SortListHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public CallFrame $frame,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        $this->frame->call->orderBy = $items;

        return new ExpressionCallSorted(
            $this->stack,
            $this->host,
            $this->frame,
        );
    }
}
