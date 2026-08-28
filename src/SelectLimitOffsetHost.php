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
        /** The limit expression the offset belongs to. */
        public AbstractExpr $count,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->limit = new LimitContext($this->count, $expr);

        return new SelectLimitAndOffset($this->context, $expr->end);
    }

    /** Begins the offset expression. */
    public static function begin(
        SelectContext $context,
        AbstractExpr $count,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context, $count),
            $end,
        );
    }
}
