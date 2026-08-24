<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class DotPath extends Expr
{
    /**
     * @param list<Name> $parts 1..3: col / table.col / db.table.col
     */
    public function __construct(
        public readonly array $parts,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
