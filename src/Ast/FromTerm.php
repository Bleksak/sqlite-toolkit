<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class FromTerm extends AbstractAstNode
{
    public function __construct(
        public FromSource $source,
        public ?Name $alias,
        public ?IndexHint $indexHint,
        public ?Join $join,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
