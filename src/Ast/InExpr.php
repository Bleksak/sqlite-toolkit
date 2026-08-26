<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class InExpr extends AbstractExpr
{
    public function __construct(
        /** may be a Vector */
        public AbstractExpr $expr,
        public InRhsInterface $rhs,
        public bool $not,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->inline(
            $this->expr,
            $this->not ? 'NOT' : '',
            'IN',
            $this->rhs->render($f),
        );
    }
}
