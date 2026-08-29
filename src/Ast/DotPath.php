<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DotPath extends AbstractExpr
{
    /** @param list<Name> $parts 1..3: col / table.col / db.table.col */
    public function __construct(
        public array $parts,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param string|list<string|Name> $parts */

    public static function create(string|array $parts): self
    {
        $names = \is_string($parts)
            ? Coerce::names(\explode('.', $parts))
            : Coerce::names($parts);

        return new self($names, 0, 0);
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
