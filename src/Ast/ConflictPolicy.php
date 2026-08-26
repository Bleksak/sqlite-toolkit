<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class ConflictPolicy extends AbstractAstNode
{
    public function __construct(
        public ConflictPolicyKind $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(string|ConflictPolicyKind $kind): self
    {
        return new self(
            kind: Coerce::enum($kind, ConflictPolicyKind::class),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \strtoupper($this->kind->value);
    }
}
