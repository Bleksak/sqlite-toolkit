<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;

/** @internal */
interface ConflictClauseHostInterface
{
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface;
}
