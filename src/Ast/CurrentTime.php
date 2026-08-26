<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class CurrentTime extends AbstractExpr
{
    public function __construct(
        public CurrentTimeKind $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'CURRENT_' . \strtoupper($this->kind->value);
    }
}
