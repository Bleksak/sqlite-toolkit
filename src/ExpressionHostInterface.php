<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
interface ExpressionHostInterface
{
    public function complete(AbstractExpr $expr): StateInterface;
}
