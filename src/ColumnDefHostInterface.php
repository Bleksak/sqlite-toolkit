<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
interface ColumnDefHostInterface
{
    public function completeColumnDef(
        ColumnDefContext $column,
        int $end,
    ): StateInterface;
}
