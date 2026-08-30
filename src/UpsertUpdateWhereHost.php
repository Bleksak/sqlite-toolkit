<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\SetItem;

final readonly class UpsertUpdateWhereHost implements ExpressionHostInterface
{
    /** @param list<SetItem> $sets */
    public function __construct(
        public InsertContext $context,
        public UpsertContext $upsert,
        public array $sets,
        public int $setEnd,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new InsertUpsertSet(
            $this->context,
            $this->upsert,
            $this->sets,
            $this->setEnd,
            $expr->end,
            $expr,
        );
    }
}
