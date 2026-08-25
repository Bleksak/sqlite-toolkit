<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;

final class SingleSelect extends AbstractAstNode implements SelectOpInterface
{
    /**
     * @param list<SelectItem> $items
     * @param list<FromTerm>|null $from
     * @param list<Expr> $groupBy
     * @param list<WindowDefn> $window
     * @param list<SortItem> $orderBy
     */
    public function __construct(
        public readonly Distinct $distinct,
        public readonly array $items,
        public readonly ?array $from,
        public readonly ?Expr $where,
        public readonly array $groupBy,
        public readonly ?Expr $having,
        public readonly array $window,
        public readonly array $orderBy,
        public readonly ?Limit $limit,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
