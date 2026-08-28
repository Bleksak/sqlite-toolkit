<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * The LIMIT clause as it is being assembled: the limit expression
 * and, once read, the offset expression — the one after OFFSET or
 * the second one of "LIMIT a, b".
 *
 * @internal
 */
final readonly class LimitContext
{
    public function __construct(
        /** The limit expression. */
        public AbstractExpr $count,
        /** The offset expression, if one was read. */
        public ?AbstractExpr $offset = null,
    ) {}
}
