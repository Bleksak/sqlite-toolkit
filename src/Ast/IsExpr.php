<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\IsMode;

final class IsExpr extends Expr
{
    public function __construct(
        public readonly Expr $left,
        /** null for the ISNULL / NOTNULL / IS [NOT] NULL forms */
        public readonly ?Expr $right,
        public readonly IsMode $mode,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
