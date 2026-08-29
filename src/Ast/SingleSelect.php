<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;

final readonly class SingleSelect extends AbstractAstNode implements
    SelectOpInterface
{
    /**
     * @param list<SelectItem> $items
     * @param list<FromTerm> $from
     * @param list<AbstractExpr> $groupBy
     * @param list<WindowDefn> $window
     * @param list<SortItem> $orderBy
     */
    public function __construct(
        public Distinct $distinct,
        public array $items,
        public array $from,
        public ?AbstractExpr $where,
        public array $groupBy,
        public ?AbstractExpr $having,
        public array $window,
        public array $orderBy,
        public ?Limit $limit,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<string|int|float|AbstractExpr|SelectItem> $items
     * @param list<string|FromTerm> $from
     * @param list<string|int|float|AbstractExpr> $groupBy
     * @param list<WindowDefn> $window
     * @param list<string|int|float|AbstractExpr|SortItem> $orderBy
     */
    public static function create(
        bool|Distinct $distinct,
        array $items = [],
        array $from = [],
        string|int|float|AbstractExpr|null $where = null,
        array $groupBy = [],
        string|int|float|AbstractExpr|null $having = null,
        array $window = [],
        array $orderBy = [],
        ?Limit $limit = null,
    ): self {
        return new self(
            distinct: Coerce::distinct($distinct),
            items: Coerce::selectItems($items),
            from: Coerce::fromTerms($from),
            where: Coerce::exprOrNull($where),
            groupBy: Coerce::exprs($groupBy),
            having: Coerce::exprOrNull($having),
            window: $window,
            orderBy: Coerce::sortItems($orderBy),
            limit: $limit,
            start: 0,
            end: 0,
        );
    }

    /** The items as written. */
    #[\Override]
    public function columns(): array
    {
        return $this->items;
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $select = 'SELECT';
        if ($this->distinct === Distinct::Distinct) {
            $select .= ' DISTINCT';
        } elseif ($this->distinct === Distinct::All) {
            $select .= ' ALL';
        }

        $lines = [
            $select
                . "\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->items,
                    )),
                    $indent,
                ),
        ];
        if ($this->from !== []) {
            $lines[] = 'FROM' . "\n" . FromSource::terms($this->from, $indent);
        }
        if ($this->where !== null) {
            $lines[] =
                'WHERE'
                . "\n"
                . $this->indented($this->where->toQuery($indent), $indent);
        }
        if ($this->groupBy !== []) {
            $lines[] =
                'GROUP BY'
                . "\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->groupBy,
                    )),
                    $indent,
                );
        }
        if ($this->having !== null) {
            $lines[] =
                'HAVING'
                . "\n"
                . $this->indented($this->having->toQuery($indent), $indent);
        }
        if ($this->window !== []) {
            $lines[] =
                'WINDOW'
                . "\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->window,
                    )),
                    $indent,
                );
        }
        if ($this->orderBy !== []) {
            $lines[] =
                'ORDER BY'
                . "\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->orderBy,
                    )),
                    $indent,
                );
        }
        if ($this->limit !== null) {
            $lines[] =
                'LIMIT'
                . "\n"
                . $this->indented(
                    $this->limit->count->toQuery($indent),
                    $indent,
                );
            if ($this->limit->offset !== null) {
                $lines[] =
                    'OFFSET'
                    . "\n"
                    . $this->indented(
                        $this->limit->offset->toQuery($indent),
                        $indent,
                    );
            }
        }

        return \implode("\n", $lines);
    }
}
