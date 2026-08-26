<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class NotNullConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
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
