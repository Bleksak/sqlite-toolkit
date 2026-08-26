<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Insert extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte> $ctes
     * @param list<Name> $columns
     * @param list<Upsert> $upserts
     * @param list<SelectItem> $returning
     */
    public function __construct(
        public array $ctes,
        public Name $table,
        public ?Name $db,
        public ?Name $alias,
        public ?ConflictPolicy $policy,
        public array $columns,
        public InsertSourceInterface $source,
        public array $upserts,
        public array $returning,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = [];
        if ($this->ctes !== []) {
            $lines[] = 'WITH' . "\n" . $f->block($f->list($this->ctes));
        }
        $head =
            'INSERT'
            . (
                $this->policy === null
                    ? ''
                    : ' OR ' . \strtoupper($this->policy->kind->value)
            )
            . ' INTO';
        $lines[] =
            $head
            . "\n"
            . $f->block($f->inline(
                ($this->db === null ? '' : $this->db->render($f) . '.')
                    . $this->table->render($f),
                $this->columns === []
                    ? ''
                    : '(' . $f->inlineList($this->columns) . ')',
                $this->alias === null ? '' : 'AS ' . $this->alias->render($f),
            ));
        $lines[] = $this->source->render($f);
        foreach ($this->upserts as $upsert) {
            $lines[] = $upsert->render($f);
        }
        if ($this->returning !== []) {
            $lines[] =
                'RETURNING' . "\n" . $f->block($f->list($this->returning));
        }

        return \implode("\n", $lines);
    }
}
