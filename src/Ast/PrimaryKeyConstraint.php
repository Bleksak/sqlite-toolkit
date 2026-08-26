<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class PrimaryKeyConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        /** DESC (no order = false). */
        public bool $desc,
        public ?ConflictPolicy $onConflict,
        public bool $autoincrement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        bool $desc = false,
        ConflictPolicy|ConflictPolicyKind|null $onConflict = null,
        bool $autoincrement = false,
    ): self {
        return new self(
            desc: $desc,
            onConflict: Coerce::conflictPolicyOrNull($onConflict),
            autoincrement: $autoincrement,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part('PRIMARY KEY', $indent),
                $this->part($this->desc ? 'DESC' : '', $indent),
                $this->part(
                    $this->onConflict === null
                        ? ''
                        : 'ON CONFLICT '
                        . \strtoupper($this->onConflict->kind->value),
                    $indent,
                ),
                $this->part(
                    $this->autoincrement ? 'AUTOINCREMENT' : '',
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
