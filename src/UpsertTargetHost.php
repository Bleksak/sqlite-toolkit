<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the conflict target of an upsert — a sort list, since each
 * item may carry ASC/DESC or NULLS.
 *
 * @internal
 */
final readonly class UpsertTargetHost implements SortListHostInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** The upsert clause read so far. */
        public UpsertContext $upsert,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        return new InsertUpsertTargetClose(
            $this->context,
            $this->upsert->withTarget($items),
            $items[\count($items) - 1]->end,
        );
    }
}
