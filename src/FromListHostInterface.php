<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Where a finished FROM list goes. The same list is the FROM clause
 * of a select and the body of a parenthesized join, so one machine
 * reads it and the host decides what it belongs to.
 *
 * @internal
 */
interface FromListHostInterface
{
    /**
     * The state the machine is in once the list is complete.
     *
     * @param list<FromTermContext> $terms
     */
    public function completeFromList(array $terms): StateInterface;
}
