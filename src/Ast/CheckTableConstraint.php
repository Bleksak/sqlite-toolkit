<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class CheckTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    public function __construct(
        public AbstractExpr $expr,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $out = 'CHECK ' . $f->parens($this->expr);
        if ($this->onConflict !== null) {
            $out .=
                ' ON CONFLICT ' . \strtoupper($this->onConflict->kind->value);
        }

        return $out;
    }
}
