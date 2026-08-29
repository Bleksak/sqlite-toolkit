<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DropConstraintAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $name,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|Name $name): self
    {
        return new self(name: Coerce::name($name), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DROP CONSTRAINT'
        . "\n"
        . $this->indented($this->name->toQuery($indent), $indent);
    }
}
