<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Case expression. The spec names this class "Case", which PHP cannot
 * declare as a class name; the alias below restores that name.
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

class_alias(CaseExpr::class, 'Bleksak\SqliteParser\Ast\Case');
