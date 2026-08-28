<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the sort list of an ORDER BY.
 *
 * @internal
 */
final readonly class SelectOrderHost implements SortListHostInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        $this->context->orderBy = $items;

        return new SelectOrderComplete(
            $this->context,
            $items[\count($items) - 1]->end,
        );
    }
}
