<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class ValuesSource extends AbstractAstNode implements
    InsertSourceInterface
{
    /**
     * @param list<list<Expr>> $rows
     */
    public function __construct(
        public readonly array $rows,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
