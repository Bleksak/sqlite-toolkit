<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A function call as it is being assembled. The arguments themselves
 * are the items of the call's parenthesis frame; what cannot live
 * there is here.
 *
 * @internal
 */
final class CallContext
{
    /** @param list<SortItem> $orderBy */
    public function __construct(
        /** The function-name token. */
        public Token $name,
        /** The DISTINCT or ALL modifier before the arguments. */
        public ?Distinct $distinct = null,
        /** Whether the argument list is the "count(*)" star form. */
        public bool $star = false,
        /** The ordered-aggregate sort list, "f(x ORDER BY y)". */
        public array $orderBy = [],
    ) {}
}
