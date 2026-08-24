<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Call extends Expr
{
    /**
     * @param list<Expr> $args
     * @param 'distinct'|'all'|null $distinct
     * @param list<SortItem>|null $orderBy
     * @param WindowRef|null $window
     */
    public function __construct(
        public readonly Name $name,
        public readonly array $args,
        public readonly bool $star,
        public readonly ?string $distinct,
        public readonly ?array $orderBy,
        public readonly ?Expr $filter,
        public readonly ?AstNode $window,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
