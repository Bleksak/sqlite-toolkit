<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the RETURNING list of a DELETE.
 *
 * @internal
 */
final readonly class DeleteReturningHost implements ReturningHostInterface
{
    public function __construct(
        /** The clauses of the DELETE read so far. */
        public DeleteContext $context,
    ) {}

    #[\Override]
    public function completeReturning(array $items): StateInterface
    {
        $this->context->returning = $items;

        return new DeleteReturningComplete(
            $this->context,
            $items[\count($items) - 1]->end,
        );
    }
}
