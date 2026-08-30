<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

/** @internal */
interface ValuesRowsHostInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function completeValuesRows(
        array $rows,
        int $start,
        int $end,
    ): StateInterface;
}
