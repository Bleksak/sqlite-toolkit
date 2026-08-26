<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class InSelect extends AbstractAstNode implements InRhsInterface
{
    public function __construct(
        public Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $f->parens($this->select);
    }
}
