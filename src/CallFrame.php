<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final class CallFrame extends ExpressionFrame
{
    /**
     * @param list<AbstractExpr> $operands
     * @param list<PendingOperatorInterface> $operators
     */
    public function __construct(
        array $operands,
        array $operators,
        int $start,
        public CallContext $call,
    ) {
        parent::__construct($operands, $operators, $start);
    }
}
