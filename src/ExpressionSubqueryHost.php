<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/**
 * Receives the select of a scalar subquery, "(SELECT …)".
 *
 * @internal
 */
final readonly class ExpressionSubqueryHost implements SelectHostInterface
{
    public function __construct(
        /** The stacks of the expression the subquery is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionSubquery($this->stack, $this->host, $select);
    }
}
