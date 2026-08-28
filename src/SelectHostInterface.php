<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/**
 * Where a finished nested select goes. A select normally ends at the
 * trailing semicolon or the end of input; one that is a subquery, a
 * CTE body or a compound term ends at a token belonging to whatever
 * encloses it, and that is what the host receives it on.
 *
 * @internal
 */
interface SelectHostInterface
{
    /** The state the machine is in once $select is complete. */
    public function completeSelect(Select $select): StateInterface;
}
