<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Cast extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $expr,
        public TypeName $type,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->parens($f->inline($this->expr, 'AS', $this->type), 'CAST');
    }
}
