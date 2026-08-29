<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CreateView extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $temp,
        public bool $ifNotExists,
        public array $columns,
        public Select $select,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param list<string|Name> $columns */
    public static function create(
        string|Name $name,
        Select $select,
        string|Name|null $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
        array $columns = [],
    ): self {
        return new self(
            name: Coerce::name($name),
            select: $select,
            db: Coerce::nameOrNull($db),
            temp: $temp,
            ifNotExists: $ifNotExists,
            columns: Coerce::names($columns),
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
                $this->temp ? 'TEMP' : '',
                'VIEW',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $this->indented(
                ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
                    . $this->name->toQuery($indent),
                $indent,
            ),
        ];
        if ($this->columns !== []) {
            $lines[] =
                '('
                . \implode(', ', \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->columns,
                ))
                . ')';
        }
        $lines[] = 'AS' . "\n" . $this->select->toQuery($indent);

        return \implode("\n", $lines);
    }
}
