<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Select;

/** @internal */
interface SelectHostInterface
{
    public function completeSelect(Select $select): StateInterface;
}
