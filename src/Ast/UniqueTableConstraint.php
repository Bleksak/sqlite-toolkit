<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class UniqueTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    /**
     * @param list<SortItem> $columns
     */
    public function __construct(
        public array $columns,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            'UNIQUE',
            $this->columns === []
                ? ''
                : '(' . $f->inlineList($this->columns) . ')',
            $this->onConflict === null
                ? ''
                : 'ON CONFLICT ' . \strtoupper($this->onConflict->kind->value),
        );
    }
}
