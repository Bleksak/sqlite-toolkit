<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class SelectGroupHost implements ExpressionListHostInterface
{
    public function __construct(
        public SelectContext $context,
    ) {}

    #[\Override]
    public function completeExpressionList(array $items): StateInterface
    {
        $this->context->groupBy = $items;

        return new SelectGroupComplete(
            $this->context,
            $items[\count($items) - 1]->end,
        );
    }
}
