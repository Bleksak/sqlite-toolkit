<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the FROM clause of an UPDATE — a SQLite extension the
 * standard build accepts.
 *
 * @internal
 */
final readonly class UpdateFromHost implements FromListHostInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
    ) {}

    #[\Override]
    public function completeFromList(array $terms): StateInterface
    {
        $this->context->from = $terms;

        return new UpdateFromComplete(
            $this->context,
            $terms[\count($terms) - 1]->end,
        );
    }
}
