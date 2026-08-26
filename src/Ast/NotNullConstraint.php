<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        return $this->onConflict === null
            ? 'NOT NULL'
            : 'NOT NULL ON CONFLICT '
            . \strtoupper($this->onConflict->kind->value);
    }
}
