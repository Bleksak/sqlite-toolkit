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
        parent::__construct($start, $end);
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
