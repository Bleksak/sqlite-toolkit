<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class IsExpr extends Expr
{
    public function __construct(
        public readonly Expr $left,
        /** null for the ISNULL / NOTNULL / IS [NOT] NULL forms */
        public readonly ?Expr $right,
        /** @var 'is'|'isnot'|'isnull'|'notnull' */
        public readonly string $mode,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
