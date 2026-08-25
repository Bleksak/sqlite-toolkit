<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
}
