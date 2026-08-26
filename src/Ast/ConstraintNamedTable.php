<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $this->constraint === null
            ? 'CONSTRAINT ' . $this->name->render($f)
            : 'CONSTRAINT '
            . $this->name->render($f)
            . ' '
            . $this->constraint->render($f);
    }
}
