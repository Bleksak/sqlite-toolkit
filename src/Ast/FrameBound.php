<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class FrameBound extends AstNode
{
    /**
     * @param 'current row'|'expr following'|'expr preceding'|'unbounded following'|'unbounded preceding' $kind
     */
    public function __construct(
        public readonly string $kind,
        public readonly ?Expr $expr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
