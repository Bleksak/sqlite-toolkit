<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

use Bleksak\SqliteToolkit\Ast\Enum\CurrentTimeKind;

final class CurrentTime extends AbstractExpr
{
    public function __construct(
        public CurrentTimeKind $kind,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(CurrentTimeKind $kind): self
    {
        return new self($kind, 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'CURRENT_' . \strtoupper($this->kind->value);
    }
}
