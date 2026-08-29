<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\TypeName;

/** @internal */
interface TypeNameHostInterface
{
    public function completeTypeName(TypeName $type): StateInterface;
}
