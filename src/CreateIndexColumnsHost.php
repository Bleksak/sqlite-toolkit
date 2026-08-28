<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;

/**
 * Receives the indexed columns of a CREATE INDEX — a sort list, since
 * each column may carry COLLATE, ASC or DESC.
 *
 * @internal
 */
final readonly class CreateIndexColumnsHost implements SortListHostInterface
{
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** The table being indexed. */
        public Name $table,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        return new CreateIndexColumnsClose(
            $this->context,
            $items[\count($items) - 1]->end,
            $this->table,
            $items,
        );
    }
}
