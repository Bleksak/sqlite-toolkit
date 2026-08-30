<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

/** @internal */
interface ReferencesHostInterface
{
    public function completeReferences(
        ForeignKeyContext $key,
        int $end,
    ): StateInterface;
}
