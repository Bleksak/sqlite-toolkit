<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\UnaryOperator;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class UnaryExpr extends AbstractExpr
{
    public function __construct(
        public UnaryOperator $op,
        public AbstractExpr $operand,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        if ($this->op === UnaryOperator::Not) {
            return $f->inline('NOT', $this->operand);
        }

        return $this->op->value . $f->part($this->operand);
    }
}
