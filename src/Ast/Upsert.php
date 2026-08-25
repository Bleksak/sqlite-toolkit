<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Upsert extends AbstractAstNode
{
    /**
     * @param list<SortItem>|null $target
     */
    public function __construct(
        public readonly ?array $target,
        public readonly ?Expr $targetWhere,
        public readonly UpsertActionInterface $action,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
