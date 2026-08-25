<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;

final readonly class Call extends AbstractExpr
{
    /**
     * @param list<AbstractExpr> $args
     * @param list<SortItem>|null $orderBy
     * @param WindowRef|null $window
     */
    public function __construct(
        public Name $name,
        public array $args,
        public bool $star,
        public ?Distinct $distinct,
        public ?array $orderBy,
        public ?AbstractExpr $filter,
        public ?AbstractAstNode $window,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
