<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;

final readonly class ForeignKeyAction extends AbstractAstNode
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
