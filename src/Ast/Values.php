<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Values extends AbstractAstNode implements SelectOpInterface
{
    /**
     * @param list<list<AbstractExpr>> $rows
     */
    public function __construct(
        public array $rows,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
