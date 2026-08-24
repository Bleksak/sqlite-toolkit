<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class LikeExpr extends Expr
{
    public function __construct(
        public readonly Expr $left,
        public readonly Expr $right,
        /** @var 'like'|'glob'|'regexp'|'match' */
        public readonly string $op,
        public readonly bool $not,
        public readonly ?Expr $escape,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
