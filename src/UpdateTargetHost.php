<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the target table of an UPDATE.
 *
 * @internal
 */
final readonly class UpdateTargetHost implements TargetTableHostInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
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

        return new UpdateTarget($this->context, $target->end);
    }
}
