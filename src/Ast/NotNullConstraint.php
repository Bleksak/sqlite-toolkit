<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class NotNullConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(ConflictPolicy|ConflictPolicyKind|null $onConflict = null): self
    {
        return new self(
            onConflict: Coerce::conflictPolicyOrNull($onConflict),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->onConflict === null
            ? 'NOT NULL'
            : 'NOT NULL ON CONFLICT '
            . \strtoupper($this->onConflict->kind->value);
    }
}
