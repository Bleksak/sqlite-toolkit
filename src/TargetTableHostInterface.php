<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Where a finished target table goes. INSERT, UPDATE and DELETE all
 * name their target the same way, so one machine reads it.
 *
 * @internal
 */
interface TargetTableHostInterface
{
    /** The state the machine is in once the target is complete. */
    public function completeTargetTable(TargetTableContext $target): StateInterface;

    /**
     * Whether an INDEXED BY or NOT INDEXED hint is allowed here. It is
     * not inside a trigger body, where the reference rejects it.
     */
    public function allowsIndexHint(): bool;
}
