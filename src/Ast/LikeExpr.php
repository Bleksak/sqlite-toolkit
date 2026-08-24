<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\LikeOp;

final class LikeExpr extends Expr
{
    public function __construct(
        public readonly Expr $left,
        public readonly Expr $right,
        public readonly LikeOp $op,
        public readonly bool $not,
        public readonly ?Expr $escape,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
