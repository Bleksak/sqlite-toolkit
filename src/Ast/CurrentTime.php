<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CurrentTime extends Expr
{
    /** @param string $kind 'date' | 'time' | 'timestamp' */
    public function __construct(
        public readonly string $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
