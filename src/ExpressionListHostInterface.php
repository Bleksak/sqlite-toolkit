<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

/** @internal */
interface ExpressionListHostInterface
{
    /** @param list<AbstractExpr> $items */
    public function completeExpressionList(array $items): StateInterface;
}
