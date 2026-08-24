<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CompoundSelect extends AstNode implements SelectOpInterface
{
    /**
     * @param list<CompoundTerm> $terms
     */
    public function __construct(
        public readonly SelectOpInterface $first,
        public readonly array $terms,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
