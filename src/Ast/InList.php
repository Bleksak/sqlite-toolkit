<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InList extends AbstractAstNode implements InRhsInterface
{
    /**
     * @param list<AbstractExpr> $items
     */
    public function __construct(
        public array $items,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<string|int|float|AbstractExpr> $items
     */
    public static function create(array $items = []): self
    {
        return new self(items: Coerce::exprs($items), start: 0, end: 0);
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
