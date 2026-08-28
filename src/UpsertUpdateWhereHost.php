<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\SetItem;

/**
 * Receives the WHERE of a DO UPDATE, which applies to the update part
 * rather than to the conflict target.
 *
 * @internal
 */
final readonly class UpsertUpdateWhereHost implements ExpressionHostInterface
{
    /** @param list<SetItem> $sets */
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** The upsert clause read so far. */
        public UpsertContext $upsert,
        /** The SET list of the DO UPDATE. */
        public array $sets,
        /** Offset just after SET. */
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
