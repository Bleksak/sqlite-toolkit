<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

use Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind;

final class ConflictPolicy extends AbstractAstNode
{
    public function __construct(
        public ConflictPolicyKind $kind,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(ConflictPolicyKind $kind): self
    {
        return new self(kind: $kind, start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \strtoupper($this->kind->value);
    }
}
