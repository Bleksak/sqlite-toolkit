<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;

final class Call extends Expr
{
    /**
     * @param list<Expr> $args
     * @param list<SortItem>|null $orderBy
     * @param WindowRef|null $window
     */
    public function __construct(
        public readonly Name $name,
        public readonly array $args,
        public readonly bool $star,
        public readonly ?Distinct $distinct,
        public readonly ?array $orderBy,
        public readonly ?Expr $filter,
        public readonly ?AbstractAstNode $window,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
