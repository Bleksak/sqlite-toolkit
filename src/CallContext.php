<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SortItem;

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
