<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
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
        public AbstractExpr $left,
        public bool $not,
    ) {
        parent::__construct($operands, $operators, $start);
    }
}
