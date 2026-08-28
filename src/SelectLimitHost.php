<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the limit expression of a LIMIT clause.
 *
 * @internal
 */
final readonly class SelectLimitHost implements ExpressionHostInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new SelectLimitCount(
            $this->context->withLimit(new LimitContext($expr)),
            $expr->end,
        );
    }
}
