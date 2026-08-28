<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the ORDER BY sort list of a window spec.
 *
 * @internal
 */
final readonly class WindowOrderHost implements SortListHostInterface
{
    public function __construct(
        /** Where the finished spec goes. */
        public WindowSpecHostInterface $host,
        /** The spec read so far. */
        public WindowSpecContext $spec,
    ) {}

    #[\Override]
    public function completeSortList(array $items): StateInterface
    {
        $this->spec->orderBy = $items;

        return new WindowSpecStart($this->host, $this->spec);
    }
}
