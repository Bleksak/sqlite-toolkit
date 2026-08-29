<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\WindowSpec;

/** @internal */
interface WindowSpecHostInterface
{
    public function completeWindowSpec(WindowSpec $spec): StateInterface;
}
