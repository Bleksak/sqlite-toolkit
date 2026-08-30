<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

/** @internal */
interface TargetTableHostInterface
{
    public function completeTargetTable(TargetTableContext $target): StateInterface;

    public function allowsIndexHint(): bool;
}
