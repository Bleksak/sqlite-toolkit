<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\ConflictPolicy;

/** @internal */
interface ConflictClauseHostInterface
{
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface;
}
