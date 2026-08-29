<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;

/** @internal */
final readonly class CreateIndexColumnsHost implements SortListHostInterface
{
    public function __construct(
        public CreateContext $context,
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
