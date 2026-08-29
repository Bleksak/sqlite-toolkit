<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Values extends AbstractAstNode implements SelectOpInterface
{
    /** @param list<list<AbstractExpr>> $rows */
    public function __construct(
        public array $rows,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param list<list<string|int|float|AbstractExpr>> $rows */
    public static function create(array $rows = []): self
    {
        return new self(rows: Coerce::rows($rows), start: 0, end: 0);
    }

    #[\Override]
    public function columns(): array
    {
        return [];
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [];
        foreach ($this->rows as $row) {
            $lines[] = $this->parens(
                $this->part(
                    \implode(', ', \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $row,
                    )),
                    $indent,
                ),
                $indent,
            );
        }

        return 'VALUES'
        . "\n"
        . $this->indented(\implode(",\n", $lines), $indent);
    }
}
