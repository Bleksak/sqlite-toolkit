<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\When;

/** @internal */
final readonly class ExpressionCaseThenHost implements ExpressionHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public CaseContext $case,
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
