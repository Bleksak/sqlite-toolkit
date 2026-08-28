<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\When;

/**
 * Receives the result of a WHEN … THEN branch and closes it.
 *
 * @internal
 */
final readonly class ExpressionCaseThenHost implements ExpressionHostInterface
{
    public function __construct(
        /** The stacks of the expression the CASE is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** The CASE read so far. */
        public CaseContext $case,
        /** The condition of this branch. */
        public AbstractExpr $condition,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ExpressionCaseResult(
            $this->stack,
            $this->host,
            $this->case->withWhen(new When(
                cond: $this->condition,
                result: $expr,
                start: $this->condition->start,
                end: $expr->end,
            )),
        );
    }
}
