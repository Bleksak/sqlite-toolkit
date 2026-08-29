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
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|Name $name, WindowSpec $spec): self
    {
        return new self(
            name: Coerce::name($name),
            spec: $spec,
            start: 0,
            end: 0,
        );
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
