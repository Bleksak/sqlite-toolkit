<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\CteMaterialized;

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
    public function toQuery(string $indent = '    '): string
    {
        $head = $this->name->toQuery($indent);
        if ($this->columns !== []) {
            $head .=
                ' ('
                . \implode(', ', \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->columns,
                ))
                . ')';
        }
        $as = 'AS';
        if ($this->materialized === CteMaterialized::Yes) {
            $as .= ' MATERIALIZED';
        } elseif ($this->materialized === CteMaterialized::No) {
            $as .= ' NOT MATERIALIZED';
        }

        return $head
        . ' '
        . $as
        . ' '
        . $this->parens($this->part($this->select, $indent), $indent);
    }
}
