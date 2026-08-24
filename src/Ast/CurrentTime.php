<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;

final class CurrentTime extends Expr
{
    public function __construct(
        public readonly CurrentTimeKind $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
