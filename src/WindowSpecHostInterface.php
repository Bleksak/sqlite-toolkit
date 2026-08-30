<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\WindowSpec;

/** @internal */
interface WindowSpecHostInterface
{
    public function completeWindowSpec(WindowSpec $spec): StateInterface;
}
