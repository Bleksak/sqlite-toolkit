<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CurrentTimeKind;

final readonly class CurrentTime extends AbstractExpr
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
