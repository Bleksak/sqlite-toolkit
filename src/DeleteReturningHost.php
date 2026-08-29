<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class DeleteReturningHost implements ReturningHostInterface
{
    public function __construct(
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
