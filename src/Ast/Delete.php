<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Delete extends AbstractAstNode implements StatementInterface
{
    /**
     * @param list<Cte>|null $ctes
     * @param list<SelectItem>|null $returning
     */
    public function __construct(
        public readonly ?array $ctes,
        public readonly Name $table,
        public readonly ?Name $db,
        public readonly ?Name $alias,
        public readonly ?IndexHint $indexHint,
        public readonly ?Expr $where,
        public readonly ?array $returning,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
