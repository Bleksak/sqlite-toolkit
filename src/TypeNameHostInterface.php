<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\TypeName;

/** @internal */
interface TypeNameHostInterface
{
    public function completeTypeName(TypeName $type): StateInterface;
}
