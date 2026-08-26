<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class When extends AbstractAstNode
{
    public function __construct(
        public AbstractExpr $cond,
        public AbstractExpr $result,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline('WHEN', $this->cond, 'THEN', $this->result);
    }
}
