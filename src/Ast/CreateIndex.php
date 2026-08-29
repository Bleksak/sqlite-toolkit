<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CreateIndex extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<SortItem> $columns */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $unique,
        public bool $ifNotExists,
        public Name $table,
        public array $columns,
        public ?AbstractExpr $where,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param list<string|int|float|AbstractExpr|SortItem> $columns */
    public static function create(
        string|Name $name,
        string|Name $table,
        string|Name|null $db = null,
        bool $unique = false,
        bool $ifNotExists = false,
        array $columns = [],
        string|int|float|AbstractExpr|null $where = null,
    ): self {
        return new self(
            name: Coerce::name($name),
            table: Coerce::name($table),
            db: Coerce::nameOrNull($db),
            unique: $unique,
            ifNotExists: $ifNotExists,
            columns: Coerce::sortItems($columns),
            where: Coerce::exprOrNull($where),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [
            \implode(' ', \array_filter([
                'CREATE',
                $this->unique ? 'UNIQUE' : '',
                'INDEX',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $this->indented(
                ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
                    . $this->name->toQuery($indent),
                $indent,
            ),
            'ON'
                . "\n"
                . $this->indented($this->table->toQuery($indent), $indent),
            $this->parens(
                $this->part(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->columns,
                    )),
                    $indent,
                ),
                $indent,
            ),
        ];
        if ($this->where !== null) {
            $lines[] =
                'WHERE'
                . "\n"
                . $this->indented($this->where->toQuery($indent), $indent);
        }

        return \implode("\n", $lines);
    }
}
