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
