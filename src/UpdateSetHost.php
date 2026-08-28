<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the SET list of an UPDATE.
 *
 * @internal
 */
final readonly class UpdateSetHost implements SetListHostInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
    ) {}

    #[\Override]
    public function completeSetList(array $sets): StateInterface
    {
        $this->context->sets = $sets;

        return new UpdateSetComplete(
            $this->context,
            $sets[\count($sets) - 1]->end,
        );
    }
}
