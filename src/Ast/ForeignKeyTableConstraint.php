<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        $parts = [
            'FOREIGN KEY',
            '(' . $f->inlineList($this->columns) . ')',
            'REFERENCES',
            ($this->db === null ? '' : $this->db->render($f) . '.')
                . $this->table->render($f),
        ];
        if ($this->refColumns !== []) {
            $parts[] = '(' . $f->inlineList($this->refColumns) . ')';
        }
        if ($this->match !== null) {
            $parts[] = 'MATCH ' . $this->match->render($f);
        }
        if ($this->onDelete !== null) {
            $parts[] = 'ON DELETE ' . $this->onDelete->render($f);
        }
        if ($this->onUpdate !== null) {
            $parts[] = 'ON UPDATE ' . $this->onUpdate->render($f);
        }
        if ($this->deferrable) {
            $parts[] =
                'DEFERRABLE'
                . ($this->initiallyDeferred ? ' INITIALLY DEFERRED' : '');
        }

        return $f->inline(...$parts);
    }
}
