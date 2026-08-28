<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the columns of a PRIMARY KEY or UNIQUE table constraint —
 * a sort list, since each item may carry COLLATE, ASC or DESC.
 *
 * @internal
 */
final readonly class TableKeyColumnsHost implements SortListHostInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** Whether this is a PRIMARY KEY rather than UNIQUE. */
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
