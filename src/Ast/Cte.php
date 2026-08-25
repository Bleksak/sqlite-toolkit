<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;

final readonly class Cte extends AbstractAstNode
{
    /**
     * @param list<Name>|null $columns
     */
    public function __construct(
        public Name $name,
        public ?array $columns,
        public CteMaterialized $materialized,
        public Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
