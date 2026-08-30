<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

/** @internal */
interface ExpressionHostInterface
{
    public function complete(AbstractExpr $expr): StateInterface;
}
