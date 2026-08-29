<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Call;

/** @internal */
interface CallHostInterface extends ExpressionHostInterface
{
    public function completeCall(Call $call): StateInterface;
}
