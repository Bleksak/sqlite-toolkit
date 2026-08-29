<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class UpdateSetHost implements SetListHostInterface
{
    public function __construct(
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
