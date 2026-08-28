<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\TypeName;

/**
 * Where a finished declared type goes. The same "typetoken" appears
 * in CAST, in column definitions and in ALTER TABLE ADD COLUMN.
 *
 * @internal
 */
interface TypeNameHostInterface
{
    /** The state the machine is in once the type is complete. */
    public function completeTypeName(TypeName $type): StateInterface;
}
