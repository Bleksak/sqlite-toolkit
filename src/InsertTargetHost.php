<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the target table of an INSERT.
 *
 * @internal
 */
final readonly class InsertTargetHost implements TargetTableHostInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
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

        return new InsertTarget($this->context, $target->end);
    }
}
