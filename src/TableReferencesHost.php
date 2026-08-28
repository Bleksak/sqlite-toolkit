<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Name;

/**
 * Receives the REFERENCES clause of a table-level FOREIGN KEY.
 *
 * @internal
 */
final readonly class TableReferencesHost implements ReferencesHostInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** The constrained columns. */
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
