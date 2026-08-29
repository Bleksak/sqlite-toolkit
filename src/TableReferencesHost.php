<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;

/** @internal */
final readonly class TableReferencesHost implements ReferencesHostInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        public CreateTableContext $body,
        public int $constraintStart,
        public array $columns,
    ) {}

    #[\Override]
    public function completeReferences(
        ForeignKeyContext $key,
        int $end,
    ): StateInterface {
        return new TableForeignComplete(
            $this->body,
            $end,
            $this->constraintStart,
            $this->columns,
            $key,
        );
    }
}
