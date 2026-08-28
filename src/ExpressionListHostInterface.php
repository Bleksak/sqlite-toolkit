<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Where a finished comma-separated expression list goes: GROUP BY,
 * VALUES rows, an index's column list.
 *
 * @internal
 */
interface ExpressionListHostInterface
{
    /**
     * The state the machine is in once the list is complete.
     *
     * @param list<AbstractExpr> $items
     */
    public function completeExpressionList(array $items): StateInterface;
}
