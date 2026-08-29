<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class CheckTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    public function __construct(
        public AbstractExpr $expr,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|int|float|AbstractExpr $expr,
        ConflictPolicy|ConflictPolicyKind|null $onConflict = null,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            onConflict: Coerce::conflictPolicyOrNull($onConflict),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $out =
            'CHECK '
            . $this->parens($this->part($this->expr, $indent), $indent);
        if ($this->onConflict !== null) {
            $out .=
                ' ON CONFLICT ' . \strtoupper($this->onConflict->kind->value);
        }

        return $out;
    }
}
