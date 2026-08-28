<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the WHERE expression of a select.
 *
 * @internal
 */
final readonly class SelectWhereHost implements ExpressionHostInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new SelectWhereComplete(
            $this->context->withWhere($expr),
            $expr->end,
        );
    }

    /** Begins the WHERE expression. */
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
