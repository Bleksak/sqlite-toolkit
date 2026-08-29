<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class UpdateFromHost implements FromListHostInterface
{
    public function __construct(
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
