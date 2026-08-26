<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        $select = 'SELECT';
        if ($this->distinct === Distinct::Distinct) {
            $select .= ' DISTINCT';
        } elseif ($this->distinct === Distinct::All) {
            $select .= ' ALL';
        }

        $lines = [$select . "\n" . $f->block($f->list($this->items))];
        if ($this->from !== []) {
            $lines[] = 'FROM' . "\n" . $f->block($f->from($this->from));
        }
        if ($this->where !== null) {
            $lines[] = $f->clause('WHERE', $this->where);
        }
        if ($this->groupBy !== []) {
            $lines[] = 'GROUP BY' . "\n" . $f->block($f->list($this->groupBy));
        }
        if ($this->having !== null) {
            $lines[] = $f->clause('HAVING', $this->having);
        }
        if ($this->window !== []) {
            $lines[] = 'WINDOW' . "\n" . $f->block($f->list($this->window));
        }
        if ($this->orderBy !== []) {
            $lines[] = 'ORDER BY' . "\n" . $f->block($f->list($this->orderBy));
        }
        if ($this->limit !== null) {
            $lines[] = $f->clause('LIMIT', $this->limit->count);
            if ($this->limit->offset !== null) {
                $lines[] = $f->clause('OFFSET', $this->limit->offset);
            }
        }

        return \implode("\n", $lines);
    }
}
