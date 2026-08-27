<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * One recognized infix operator: what to build, how tightly it binds
 * (via its kind), whether it is negated (NOT IN, NOT LIKE…), and for
 * the IS NULL / IS NOT NULL forms the end of its token sequence.
 */
final readonly class InfixOperator
{
    public function __construct(
        public InfixKind $kind,
        public bool $not = false,
        public int $end = 0,
    ) {}
}
