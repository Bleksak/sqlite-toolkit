<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CompoundSelect extends AbstractAstNode implements
    SelectOpInterface
{
    /**
     * @param list<CompoundTerm> $terms
     */
    public function __construct(
        public SelectOpInterface $first,
        public array $terms,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
