<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class WindowOrderHost implements SortListHostInterface
{
    public function __construct(
        public WindowSpecHostInterface $host,
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        $this->spec->orderBy = $items;

        return new WindowSpecStart($this->host, $this->spec);
    }
}
