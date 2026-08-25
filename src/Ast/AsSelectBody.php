<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class AsSelectBody extends AstNode implements TableBodyInterface
{
    public function __construct(
        public readonly Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
