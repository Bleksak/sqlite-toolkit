<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * The right-hand side of an IN.
 *
 * @internal
 */
final class InListFrame extends ExpressionFrame
{
    /**
     * @param list<AbstractExpr> $operands
     * @param list<PendingOperatorInterface> $operators
     */
    public function __construct(
        array $operands,
        array $operators,
        int $start,
        /** The left operand of the IN. */
        public AbstractExpr $left,
        /** Whether the IN is negated. */
        public bool $not,
    ) {
        parent::__construct($operands, $operators, $start);
    }
}
