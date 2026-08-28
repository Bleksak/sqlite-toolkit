<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * The argument list of a function call.
 *
 * @internal
 */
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
        /** The call being read. */
        public CallContext $call,
    ) {
        parent::__construct($operands, $operators, $start);
    }
}
