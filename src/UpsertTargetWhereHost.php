<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class UpsertTargetWhereHost implements ExpressionHostInterface
{
    public function __construct(
        public InsertContext $context,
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

    public static function begin(
        InsertContext $context,
        UpsertContext $upsert,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack(
                new self($context, $upsert),
                $context->numbering,
            ),
            $end,
        );
    }
}
