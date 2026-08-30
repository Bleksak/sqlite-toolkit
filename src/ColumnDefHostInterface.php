<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

/** @internal */
interface ColumnDefHostInterface
{
    public function completeColumnDef(
        ColumnDefContext $column,
        int $end,
    ): StateInterface;
}
