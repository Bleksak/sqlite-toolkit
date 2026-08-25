<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * Named table constraint: `CONSTRAINT nm …`. `constraint` is null for a
 * name-only entry (`CONSTRAINT nm` with no constraint body).
 */
final class ConstraintNamedTable extends AbstractAstNode implements
    TableConstraintInterface
{
    public function __construct(
        public readonly Name $name,
        public readonly ?TableConstraintInterface $constraint,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
