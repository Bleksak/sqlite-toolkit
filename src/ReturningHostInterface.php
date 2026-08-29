<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\SelectItem;

/** @internal */
interface ReturningHostInterface
{
    /** @param list<SelectItem> $items */
    public function completeReturning(array $items): StateInterface;
}
