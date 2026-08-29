<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class TableKeyColumnsHost implements SortListHostInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $constraintStart,
        public bool $primary,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        return new TableKeyColumnsClose(
            $this->body,
            $items[\count($items) - 1]->end,
            $this->constraintStart,
            $this->primary,
            $items,
        );
    }
}
