<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Case expression (the SQLite grammar names this "Case", a reserved
 * word PHP cannot use as a class name).
 */
final readonly class CaseExpr extends AbstractExpr
{
    /**
     * @param list<When> $whens size ≥ 1
     */
    public function __construct(
        public ?AbstractExpr $operand,
        public array $whens,
        public ?AbstractExpr $elseExpr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
