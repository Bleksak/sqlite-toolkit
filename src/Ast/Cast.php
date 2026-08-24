<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Cast extends Expr
{
    public function __construct(
        public readonly Expr $expr,
        public readonly TypeName $type,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
