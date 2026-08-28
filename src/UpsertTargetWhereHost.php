<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the WHERE of an upsert conflict target.
 *
 * @internal
 */
final readonly class UpsertTargetWhereHost implements ExpressionHostInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** The upsert clause read so far. */
        public UpsertContext $upsert,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new InsertUpsertTargeted(
            $this->context,
            $this->upsert->withTargetWhere($expr),
            $expr->end,
        );
    }

    /** Begins the target WHERE. */
    public static function begin(
        InsertContext $context,
        UpsertContext $upsert,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context, $upsert),
            $end,
        );
    }
}
