<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Vector extends AbstractExpr
{
    /** @param list<AbstractExpr> $items size ≥ 2 */
    public function __construct(
        public array $items,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param list<string|int|float|AbstractExpr> $items */

    public static function create(array $items): self
    {
        return new self(Coerce::exprs($items), 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->parens(
            $this->part(
                \implode(",\n", \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->items,
                )),
                $indent,
            ),
            $indent,
        );
    }
}
