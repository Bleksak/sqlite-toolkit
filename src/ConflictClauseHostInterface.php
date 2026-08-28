<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ConflictPolicy;

/**
 * Where a finished ON CONFLICT clause goes. Several constraints take
 * one, so one machine reads it.
 *
 * @internal
 */
interface ConflictClauseHostInterface
{
    /** The state the machine is in once the clause is complete. */
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface;
}
