<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the offset expression of a LIMIT clause — the one after
 * OFFSET or the second one of "LIMIT a, b".
 *
 * @internal
 */
final readonly class SelectLimitOffsetHost implements ExpressionHostInterface
{
    public function __construct(
        /** The clauses of the select, with the limit expression in. */
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $limit = $this->context->limit;
        \assert($limit !== null);

        return new SelectLimitAndOffset(
            $this->context->withLimit(new LimitContext($limit->count, $expr)),
            $expr->end,
        );
    }

    /** Begins the offset expression. */
    public static function begin(
        SelectContext $context,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context),
            $end,
        );
    }
}
