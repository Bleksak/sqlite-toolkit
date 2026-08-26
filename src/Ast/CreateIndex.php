<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        $lines = [
            \implode(' ', \array_filter([
                'CREATE',
                $this->unique ? 'UNIQUE' : '',
                'INDEX',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $f->block(
                ($this->db === null ? '' : $this->db->render($f) . '.')
                    . $this->name->render($f),
            ),
            'ON' . "\n" . $f->block($this->table->render($f)),
            $f->parens($f->list($this->columns)),
        ];
        if ($this->where !== null) {
            $lines[] = $f->clause('WHERE', $this->where);
        }

        return \implode("\n", $lines);
    }
}
