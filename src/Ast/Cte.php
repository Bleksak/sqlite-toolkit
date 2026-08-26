<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;
use Bleksak\SqliteParser\SqlFormatter;

final readonly class Cte extends AbstractAstNode
{
    /**
     * @param list<Name> $columns
     */
    public function __construct(
        public Name $name,
        public array $columns,
        public CteMaterialized $materialized,
        public Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $head = $this->name->render($f);
        if ($this->columns !== []) {
            $head .= ' (' . $f->inlineList($this->columns) . ')';
        }
        $as = 'AS';
        if ($this->materialized === CteMaterialized::Yes) {
            $as .= ' MATERIALIZED';
        } elseif ($this->materialized === CteMaterialized::No) {
            $as .= ' NOT MATERIALIZED';
        }

        return $head . ' ' . $as . ' ' . $f->parens($this->select);
    }
}
