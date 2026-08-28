<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the PARTITION BY expressions of a window spec.
 *
 * @internal
 */
final readonly class WindowPartitionHost implements ExpressionListHostInterface
{
    public function __construct(
        /** Where the finished spec goes. */
        public WindowSpecHostInterface $host,
        /** The spec read so far. */
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function completeExpressionList(array $items): StateInterface
    {
        $this->spec->partitionBy = $items;

        return new WindowSpecStart($this->host, $this->spec);
    }
}
