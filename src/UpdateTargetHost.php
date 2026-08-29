<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class UpdateTargetHost implements TargetTableHostInterface
{
    public function __construct(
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
