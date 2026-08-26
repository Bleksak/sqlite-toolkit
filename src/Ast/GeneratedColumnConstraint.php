<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class GeneratedColumnConstraint extends
    AbstractAstNode implements ColumnConstraintInterface
{
    public function __construct(
        public AbstractExpr $expr,
        /** true = STORED, false = VIRTUAL. */
        public bool $stored,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $out = 'GENERATED ALWAYS AS ' . $f->parens($this->expr);

        return $this->stored ? $out . ' STORED' : $out;
    }
}
