<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Where finished VALUES rows go: a standalone VALUES query, a term of
 * a compound chain, or the source of an INSERT.
 *
 * @internal
 */
interface ValuesRowsHostInterface
{
    /**
     * The state the machine is in once the rows are complete.
     *
     * @param list<list<AbstractExpr>> $rows
     */
    public function completeValuesRows(
        array $rows,
        int $start,
        int $end,
    ): StateInterface;
}
