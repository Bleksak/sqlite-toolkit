<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

use Bleksak\SqliteToolkit\Ast\Enum\ForeignKeyActionKind;

final class ForeignKeyAction extends AbstractAstNode
{
    public function __construct(
        public ForeignKeyActionKind $kind,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(ForeignKeyActionKind $kind): self
    {
        return new self(kind: $kind, start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \strtoupper($this->kind->value);
    }
}
