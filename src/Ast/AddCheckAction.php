<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class AddCheckAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public ?Name $name,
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
        string|Name|null $name = null,
        ConflictPolicy|ConflictPolicyKind|null $onConflict = null,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            name: Coerce::nameOrNull($name),
            onConflict: Coerce::conflictPolicyOrNull($onConflict),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $out = $this->name === null
            ? 'ADD CHECK '
            . $this->parens($this->part($this->expr, $indent), $indent)
            : 'ADD CONSTRAINT '
            . $this->name->toQuery($indent)
            . ' CHECK '
            . $this->parens($this->part($this->expr, $indent), $indent);
        if ($this->onConflict !== null) {
            $out .=
                ' ON CONFLICT ' . \strtoupper($this->onConflict->kind->value);
        }

        return $out;
    }
}
