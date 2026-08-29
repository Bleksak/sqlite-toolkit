<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class SelectOrderHost implements SortListHostInterface
{
    public function __construct(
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
