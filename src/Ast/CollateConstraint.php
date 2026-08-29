<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CollateConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public Name $collation,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|Name $collation): self
    {
        return new self(collation: Coerce::name($collation), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'COLLATE ' . $this->collation->toQuery($indent);
    }
}
