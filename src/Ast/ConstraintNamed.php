<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Named column constraint: `CONSTRAINT nm …`.
 */
final readonly class ConstraintNamed extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public Name $name,
        public ColumnConstraintInterface $constraint,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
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
