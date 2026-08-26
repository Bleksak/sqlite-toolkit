<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class PrimaryKeyConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        /** DESC (no order = false). */
        public bool $desc,
        public ?ConflictPolicy $onConflict,
        public bool $autoincrement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            'PRIMARY KEY',
            $this->desc ? 'DESC' : '',
            $this->onConflict === null
                ? ''
                : 'ON CONFLICT ' . \strtoupper($this->onConflict->kind->value),
            $this->autoincrement ? 'AUTOINCREMENT' : '',
        );
    }
}
