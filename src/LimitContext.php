<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * The LIMIT clause as it is being assembled: the limit-expression
 * token and, once consumed, the offset-expression token — the one
 * after OFFSET or the second one of "LIMIT a, b".
 *
 * @internal
 */
final class LimitContext
{
    public function __construct(
        /** The limit-expression token. */
        public Token $count,
        /** The offset-expression token, if one was consumed. */
        public ?Token $offset = null,
    ) {}
}
