<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Upsert extends AbstractAstNode
{
    /**
     * @param list<SortItem>|null $target
     */
    public function __construct(
        public ?array $target,
        public ?AbstractExpr $targetWhere,
        public UpsertActionInterface $action,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
