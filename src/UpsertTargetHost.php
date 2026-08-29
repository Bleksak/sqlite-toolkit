<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class UpsertTargetHost implements SortListHostInterface
{
    public function __construct(
        public InsertContext $context,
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
