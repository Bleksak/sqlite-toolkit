<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
    public function toQuery(string $indent = '    '): string
    {
        return (
            $this->name->toQuery($indent)
            . ' AS '
            . $this->parens($this->part($this->spec, $indent), $indent)
        );
    }
}
