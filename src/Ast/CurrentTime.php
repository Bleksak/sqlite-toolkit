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
        parent::__construct($start, $end);
    }

    public static function create(string|CurrentTimeKind $kind): self
    {
        return new self(Coerce::enum($kind, CurrentTimeKind::class), 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'CURRENT_' . \strtoupper($this->kind->value);
    }
}
