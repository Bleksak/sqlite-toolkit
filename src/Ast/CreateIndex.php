<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CreateIndex extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<SortItem> $columns */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $unique,
        public bool $ifNotExists,
        public Name $table,
        public array $columns,
        public ?AbstractExpr $where,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
