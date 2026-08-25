<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DoUpdate extends AbstractAstNode implements
    UpsertActionInterface
{
    /**
     * @param list<SetItem> $sets
     */
    public function __construct(
        public array $sets,
        public ?AbstractExpr $where,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
