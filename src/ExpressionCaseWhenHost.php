<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class ExpressionCaseWhenHost implements ExpressionHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public CaseContext $case,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ExpressionCaseCondition($this->stack, $this->case, $expr);
    }
}
