<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the ELSE result of a CASE.
 *
 * @internal
 */
final readonly class ExpressionCaseElseHost implements ExpressionHostInterface
{
    public function __construct(
        /** The stacks of the expression the CASE is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** The CASE read so far. */
        public CaseContext $case,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new ExpressionCaseElseResult(
            $this->stack,
            $this->host,
            $this->case->withElse($expr),
        );
    }
}
