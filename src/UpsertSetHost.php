<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class UpsertSetHost implements SetListHostInterface
{
    public function __construct(
        public InsertContext $context,
        public UpsertContext $upsert,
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
