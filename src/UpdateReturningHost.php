<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the RETURNING list of an UPDATE.
 *
 * @internal
 */
final readonly class UpdateReturningHost implements ReturningHostInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
    ) {}

    #[\Override]
    public function completeReturning(array $items): StateInterface
    {
        $this->context->returning = $items;

        return new UpdateReturningComplete(
            $this->context,
            $items[\count($items) - 1]->end,
        );
    }
}
