<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class SetItem extends AbstractAstNode
{
    /**
     * @param list<Name> $columns
     */
    public function __construct(
        public array $columns,
        public AbstractExpr $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<string|Name> $columns
     */
    public static function create(
        string|int|float|AbstractExpr $value,
        array $columns = [],
    ): self {
        return new self(
            value: Coerce::expr($value),
            columns: Coerce::names($columns),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $columns = \count($this->columns) > 1
            ? '('
            . \implode(', ', \array_map(
                static fn(AbstractAstNode $n): string => $n->toQuery($indent),
                $this->columns,
            ))
            . ')'
            : $this->columns[0]->toQuery($indent);

        return \implode(' ', \array_filter(
            [
                $this->part($columns, $indent),
                $this->part('=', $indent),
                $this->part($this->value, $indent),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
