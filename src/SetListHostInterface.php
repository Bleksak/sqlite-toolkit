<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\SetItem;

/** @internal */
interface SetListHostInterface
{
    /** @param list<SetItem> $sets */
    public function completeSetList(array $sets): StateInterface;
}
