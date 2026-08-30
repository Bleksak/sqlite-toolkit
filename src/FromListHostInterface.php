<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

/** @internal */
interface FromListHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function completeFromList(array $terms): StateInterface;
}
