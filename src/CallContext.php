<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Enum\Distinct;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SortItem;

final class CallContext
{
    /** @param list<SortItem> $orderBy */
    public function __construct(
        public Name $name,
        public ?Distinct $distinct = null,
        public bool $star = false,
        public array $orderBy = [],
    ) {}
}
