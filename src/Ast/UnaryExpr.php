<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;

final readonly class UnaryExpr extends AbstractExpr
{
    public function __construct(
        public UnaryOperator $op,
        public AbstractExpr $operand,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
