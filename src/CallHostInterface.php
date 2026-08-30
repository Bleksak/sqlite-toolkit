<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Call;

/** @internal */
interface CallHostInterface extends ExpressionHostInterface
{
    public function completeCall(Call $call): StateInterface;
}
