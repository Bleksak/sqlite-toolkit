<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ConstraintNamed extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public Name $name,
        public ColumnConstraintInterface $constraint,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|Name $name,
        ColumnConstraintInterface $constraint,
    ): self {
        return new self(
            name: Coerce::name($name),
            constraint: $constraint,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return (
            'CONSTRAINT '
            . $this->name->toQuery($indent)
            . ' '
            . $this->constraint->toQuery($indent)
        );
    }
}
