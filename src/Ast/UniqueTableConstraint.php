<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
