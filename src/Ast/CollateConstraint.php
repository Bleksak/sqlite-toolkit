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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'COLLATE ' . $this->collation->toQuery($indent);
    }
}
