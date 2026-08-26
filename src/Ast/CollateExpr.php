<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class CollateExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $expr,
        public Name $collation,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline($this->expr, 'COLLATE', $this->collation);
    }
}
