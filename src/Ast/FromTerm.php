<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class FromTerm extends AstNode
{
    public function __construct(
        public readonly FromSource $source,
        public readonly ?Name $alias,
        public readonly ?IndexHint $indexHint,
        public readonly ?Join $join,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
