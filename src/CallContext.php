<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final class CallContext
{
    /** @param list<SortItem> $orderBy */
    public function __construct(
        public Token $name,
        public ?Distinct $distinct = null,
        public bool $star = false,
        public array $orderBy = [],
    ) {}
}
