<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/** @internal */
interface SelectHostInterface
{
    public function completeSelect(Select $select): StateInterface;
}
