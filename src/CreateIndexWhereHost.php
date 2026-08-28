<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SortItem;

/**
 * Receives the partial-index condition of a CREATE INDEX.
 *
 * @internal
 */
final readonly class CreateIndexWhereHost implements ExpressionHostInterface
{
    /** @param list<SortItem> $columns */
    public function __construct(
        /** The head of the CREATE read so far. */
        public CreateContext $context,
        /** The table being indexed. */
        public Name $table,
        /** The indexed columns. */
        public array $columns,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new CreateIndexComplete(
            $this->context,
            $expr->end,
            $this->table,
            $this->columns,
            $expr,
        );
    }
}
