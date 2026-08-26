<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class UniqueTableConstraint extends AbstractAstNode implements
    TableConstraintInterface
{
    /**
     * @param list<SortItem> $columns
     */
    public function __construct(
        public array $columns,
        public ?ConflictPolicy $onConflict,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<string|int|float|AbstractExpr|SortItem> $columns
     */
    public static function create(
        array $columns = [],
        ConflictPolicy|ConflictPolicyKind|null $onConflict = null,
    ): self {
        return new self(
            columns: Coerce::sortItems($columns),
            onConflict: Coerce::conflictPolicyOrNull($onConflict),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part('UNIQUE', $indent),
                $this->part(
                    $this->columns === []
                        ? ''
                        : '('
                        . \implode(', ', \array_map(
                            static fn(AbstractAstNode $n): string => $n->toQuery(
                                $indent,
                            ),
                            $this->columns,
                        ))
                        . ')',
                    $indent,
                ),
                $this->part(
                    $this->onConflict === null
                        ? ''
                        : 'ON CONFLICT '
                        . \strtoupper($this->onConflict->kind->value),
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
