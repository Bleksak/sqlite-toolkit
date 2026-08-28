<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\WindowSpec;

/**
 * Where a finished window specification goes: the OVER of a call, or
 * one definition of a select's WINDOW clause.
 *
 * @internal
 */
interface WindowSpecHostInterface
{
    /** The state the machine is in once the spec is complete. */
    public function completeWindowSpec(WindowSpec $spec): StateInterface;
}
