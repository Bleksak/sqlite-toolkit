<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        return (
            'CONSTRAINT '
            . $this->name->render($f)
            . ' '
            . $this->constraint->render($f)
        );
    }
}
