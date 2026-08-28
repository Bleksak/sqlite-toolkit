<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the HAVING expression of a select.
 *
 * @internal
 */
final readonly class SelectHavingHost implements ExpressionHostInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->having = $expr;

        return new SelectHavingComplete($this->context, $expr->end);
    }

    /** Begins the HAVING expression. */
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
