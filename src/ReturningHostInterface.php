<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\SelectItem;

/** @internal */
interface ReturningHostInterface
{
    /** @param list<SelectItem> $items */
    public function completeReturning(array $items): StateInterface;
}
