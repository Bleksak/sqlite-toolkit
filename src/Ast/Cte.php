<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;

final class Cte extends AbstractAstNode
{
    /**
     * @param list<Name>|null $columns
     */
    public function __construct(
        public readonly Name $name,
        public readonly ?array $columns,
        public readonly CteMaterialized $materialized,
        public readonly Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
