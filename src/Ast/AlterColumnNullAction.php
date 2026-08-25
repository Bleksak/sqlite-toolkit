<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class AlterColumnNullAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $column,
        /** true = SET NOT NULL, false = DROP NOT NULL */
        public bool $notNull,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
