<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Named table constraint: `CONSTRAINT nm …`. `constraint` is null for a
 * name-only entry (`CONSTRAINT nm` with no constraint body).
 */
final readonly class ConstraintNamedTable extends AbstractAstNode implements
    TableConstraintInterface
{
    public function __construct(
        public Name $name,
        public ?TableConstraintInterface $constraint,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|Name $name,
        ?TableConstraintInterface $constraint = null,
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
        return $this->constraint === null
            ? 'CONSTRAINT ' . $this->name->toQuery($indent)
            : 'CONSTRAINT '
            . $this->name->toQuery($indent)
            . ' '
            . $this->constraint->toQuery($indent);
    }
}
