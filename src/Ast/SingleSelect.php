<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;

final readonly class SingleSelect extends AbstractAstNode implements
    SelectOpInterface
{
    /**
     * @param list<SelectItem> $items
     * @param list<FromTerm>|null $from
     * @param list<AbstractExpr> $groupBy
     * @param list<WindowDefn> $window
     * @param list<SortItem> $orderBy
     */
    public function __construct(
        public Distinct $distinct,
        public array $items,
        public ?array $from,
        public ?AbstractExpr $where,
        public array $groupBy,
        public ?AbstractExpr $having,
        public array $window,
        public array $orderBy,
        public ?Limit $limit,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
