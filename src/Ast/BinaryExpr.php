<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\BinaryOperator;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class BinaryExpr extends AbstractExpr
{
    public function __construct(
        public BinaryOperator $op,
        public AbstractExpr $left,
        public AbstractExpr $right,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            $this->left,
            \strtoupper($this->op->value),
            $this->right,
        );
    }
}
