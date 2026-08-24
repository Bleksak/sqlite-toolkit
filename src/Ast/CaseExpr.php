<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Case expression (the SQLite grammar names this "Case", a reserved
 * word PHP cannot use as a class name).
 */
final class CaseExpr extends Expr
{
    /**
     * @param list<When> $whens size ≥ 1
     */
    public function __construct(
        public readonly ?Expr $operand,
        public readonly array $whens,
        public readonly ?Expr $elseExpr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
