<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the target table of a DELETE.
 *
 * @internal
 */
final readonly class DeleteTargetHost implements TargetTableHostInterface
{
    public function __construct(
        /** The clauses of the DELETE read so far. */
        public DeleteContext $context,
    ) {}

    #[\Override]
    public function allowsIndexHint(): bool
    {
        return !$this->context->inTrigger;
    }

    #[\Override]
    public function completeTargetTable(TargetTableContext $target): StateInterface
    {
        $this->context->target = $target;

        return new DeleteTarget($this->context, $target->end);
    }
}
