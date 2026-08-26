<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CheckConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public AbstractExpr $expr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'CHECK '
        . $this->parens($this->part($this->expr, $indent), $indent);
    }
}
