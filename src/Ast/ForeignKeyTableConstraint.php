<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ForeignKeyTableConstraint extends
    AbstractAstNode implements TableConstraintInterface
{
    /**
     * @param list<Name> $columns
     * @param list<Name> $refColumns
     */
    public function __construct(
        public array $columns,
        public Name $table,
        public ?Name $db,
        public array $refColumns,
        public ?Name $match,
        public ?ForeignKeyAction $onDelete,
        public ?ForeignKeyAction $onUpdate,
        public bool $deferrable,
        public bool $initiallyDeferred,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /**
     * @param list<string|Name> $columns
     * @param list<string|Name> $refColumns
     */
    public static function create(
        string|Name $table,
        array $columns = [],
        string|Name|null $db = null,
        array $refColumns = [],
        string|Name|null $match = null,
        ?ForeignKeyAction $onDelete = null,
        ?ForeignKeyAction $onUpdate = null,
        bool $deferrable = false,
        bool $initiallyDeferred = false,
    ): self {
        return new self(
            table: Coerce::name($table),
            columns: Coerce::names($columns),
            db: Coerce::nameOrNull($db),
            refColumns: Coerce::names($refColumns),
            match: Coerce::nameOrNull($match),
            onDelete: $onDelete,
            onUpdate: $onUpdate,
            deferrable: $deferrable,
            initiallyDeferred: $initiallyDeferred,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $parts = [
            'FOREIGN KEY',
            '('
                . \implode(', ', \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->columns,
                ))
                . ')',
            'REFERENCES',
            ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
                . $this->table->toQuery($indent),
        ];
        if ($this->refColumns !== []) {
            $parts[] =
                '('
                . \implode(', ', \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->refColumns,
                ))
                . ')';
        }
        if ($this->match !== null) {
            $parts[] = 'MATCH ' . $this->match->toQuery($indent);
        }
        if ($this->onDelete !== null) {
            $parts[] = 'ON DELETE ' . $this->onDelete->toQuery($indent);
        }
        if ($this->onUpdate !== null) {
            $parts[] = 'ON UPDATE ' . $this->onUpdate->toQuery($indent);
        }
        if ($this->deferrable) {
            $parts[] =
                'DEFERRABLE'
                . ($this->initiallyDeferred ? ' INITIALLY DEFERRED' : '');
        }

        return \implode(' ', \array_filter(
            $parts,
            static fn(string $p): bool => $p !== '',
        ));
    }
}
