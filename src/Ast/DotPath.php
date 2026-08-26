<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DotPath extends AbstractExpr
{
    /**
     * @param list<Name> $parts 1..3: col / table.col / db.table.col
     */
    public function __construct(
        public array $parts,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode('.', \array_map(
            static fn(Name $part): string => $part->toQuery($indent),
            $this->parts,
        ));
    }
}
