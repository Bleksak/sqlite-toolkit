<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Name;

/** @internal */
interface StarHostInterface extends ExpressionHostInterface
{
    public function star(int $start, int $end): StateInterface;

    public function qualifiedStar(Name $table, int $end): StateInterface;
}
