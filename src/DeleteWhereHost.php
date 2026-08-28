<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the WHERE expression of a DELETE.
 *
 * @internal
 */
final readonly class DeleteWhereHost implements ExpressionHostInterface
{
    public function __construct(
        /** The clauses of the DELETE read so far. */
        public DeleteContext $context,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->where = $expr;

        return new DeleteWhereComplete($this->context, $expr->end);
    }

    /** Begins the WHERE expression. */
    public static function begin(
        DeleteContext $context,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context),
            $end,
        );
    }
}
