<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class WindowDefn extends AbstractAstNode
{
    public function __construct(
        public Name $name,
        public WindowSpec $spec,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $this->name->render($f) . ' AS ' . $f->parens($this->spec);
    }
}
