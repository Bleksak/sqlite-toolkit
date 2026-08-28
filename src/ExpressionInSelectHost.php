<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Select;

/**
 * Receives the select of an "IN (SELECT …)" right-hand side.
 *
 * @internal
 */
final readonly class ExpressionInSelectHost implements SelectHostInterface
{
    public function __construct(
        /** The stacks of the expression the IN is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** The left operand of the IN. */
        public AbstractExpr $left,
        /** Whether the IN is negated. */
        public bool $not,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionInSelect(
            $this->stack,
            $this->host,
            $this->left,
            $this->not,
            $select,
        );
    }
}
