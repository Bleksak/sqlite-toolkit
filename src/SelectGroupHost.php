<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the expressions of a GROUP BY.
 *
 * @internal
 */
final readonly class SelectGroupHost implements ExpressionListHostInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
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
