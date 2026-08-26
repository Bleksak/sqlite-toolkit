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
        parent::__construct($start, $end);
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
