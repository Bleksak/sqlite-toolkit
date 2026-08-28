<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the sort list of an ordered aggregate, "f(x ORDER BY y)".
 *
 * @internal
 */
final readonly class ExpressionCallSortHost implements SortListHostInterface
{
    public function __construct(
        /** The operand and operator stacks read so far. */
        public ExpressionStack $stack,
        /** Where the finished expression goes. */
        public ExpressionHostInterface $host,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        ExpressionCall::of($this->stack)->orderBy = $items;

        return new ExpressionCallSorted($this->stack, $this->host);
    }
}
