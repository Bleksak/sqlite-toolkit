<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class DoUpdate extends AbstractAstNode implements UpsertActionInterface
{
    /**
     * @param list<SetItem> $sets
     */
    public function __construct(
        public readonly array $sets,
        public readonly ?Expr $where,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
