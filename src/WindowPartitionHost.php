<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class WindowPartitionHost implements ExpressionListHostInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function completeExpressionList(array $items): StateInterface
    {
        $this->spec->partitionBy = $items;

        return new WindowSpecStart($this->host, $this->spec);
    }
}
