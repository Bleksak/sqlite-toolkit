<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class InsertReturningHost implements ReturningHostInterface
{
    public function __construct(
        public InsertContext $context,
    ) {}

    #[\Override]
    public function completeReturning(array $items): StateInterface
    {
        $this->context->returning = $items;

        return new InsertReturningComplete(
            $this->context,
            $items[\count($items) - 1]->end,
        );
    }
}
