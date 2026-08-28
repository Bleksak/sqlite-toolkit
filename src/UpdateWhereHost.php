<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the WHERE expression of an UPDATE.
 *
 * @internal
 */
final readonly class UpdateWhereHost implements ExpressionHostInterface
{
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->where = $expr;

        return new UpdateWhereComplete($this->context, $expr->end);
    }

    /** Begins the WHERE expression. */
    public static function begin(
        UpdateContext $context,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context),
            $end,
        );
    }
}
