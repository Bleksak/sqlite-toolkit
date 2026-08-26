<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class WindowRef extends AbstractAstNode
{
    public function __construct(
        public ?WindowSpec $spec,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        if ($this->name !== null) {
            return $this->name->render($f);
        }

        return $f->parens($this->spec);
    }
}
