<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Cte extends AstNode
{
    /**
     * @param list<Name>|null $columns
     * @param 'any'|'yes'|'no' $materialized
     */
    public function __construct(
        public readonly Name $name,
        public readonly ?array $columns,
        public readonly string $materialized,
        public readonly Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
