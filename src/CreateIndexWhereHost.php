<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SortItem;

final readonly class CreateIndexWhereHost implements ExpressionHostInterface
{
    /** @param list<SortItem> $columns */
    public function __construct(
        public CreateContext $context,
        public Name $table,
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
