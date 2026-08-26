<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class AlterColumnNullAction extends AbstractAstNode implements
    AlterActionInterface
{
    public function __construct(
        public Name $column,
        /** true = SET NOT NULL, false = DROP NOT NULL */
        public bool $notNull,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|Name $column,
        bool $notNull = false,
        ConflictPolicy|ConflictPolicyKind|null $onConflict = null,
    ): self {
        return new self(
            column: Coerce::name($column),
            notNull: $notNull,
            onConflict: Coerce::conflictPolicyOrNull($onConflict),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [
            'ALTER COLUMN'
                . "\n"
                . $this->indented($this->column->toQuery($indent), $indent),
        ];
        if ($this->notNull) {
            $lines[] =
                'SET NOT NULL'
                . (
                    $this->onConflict === null
                        ? ''
                        : ' ON CONFLICT '
                        . \strtoupper($this->onConflict->kind->value)
                );
        } else {
            $lines[] = 'DROP NOT NULL';
        }

        return \implode("\n", $lines);
    }
}
