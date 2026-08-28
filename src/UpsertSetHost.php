<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the SET list of a DO UPDATE.
 *
 * @internal
 */
final readonly class UpsertSetHost implements SetListHostInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** The upsert clause read so far. */
        public UpsertContext $upsert,
        /** Offset just after SET. */
        public int $setEnd,
    ) {}

    #[\Override]
    public function completeSetList(array $sets): StateInterface
    {
        return new InsertUpsertSet(
            $this->context,
            $this->upsert,
            $sets,
            $this->setEnd,
            $sets[\count($sets) - 1]->end,
        );
    }
}
