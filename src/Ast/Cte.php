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

    /**
     * @param list<string|Name> $columns
     */
    public static function create(
        string|Name $name,
        string|CteMaterialized $materialized,
        Select $select,
        array $columns = [],
    ): self {
        return new self(
            name: Coerce::name($name),
            materialized: Coerce::enum($materialized, CteMaterialized::class),
            select: $select,
            columns: Coerce::names($columns),
            start: 0,
            end: 0,
        );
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
