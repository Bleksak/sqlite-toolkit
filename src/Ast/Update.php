<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Update extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte> $ctes
     * @param list<SetItem> $sets
     * @param list<FromTerm> $from
     * @param list<SelectItem> $returning
     */
    public function __construct(
        public array $ctes,
        public Name $table,
        public ?Name $db,
        public ?Name $alias,
        public ?ConflictPolicy $policy,
        public ?IndexHint $indexHint,
        public array $sets,
        public array $from,
        public ?AbstractExpr $where,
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
            'UPDATE'
            . (
                $this->policy === null
                    ? ''
                    : ' OR ' . \strtoupper($this->policy->kind->value)
            );
        $lines[] =
            $head
            . "\n"
            . $f->block($f->inline(
                ($this->db === null ? '' : $this->db->render($f) . '.')
                    . $this->table->render($f),
                $this->alias === null ? '' : 'AS ' . $this->alias->render($f),
                $this->indexHint,
            ));
        $lines[] = 'SET' . "\n" . $f->block($f->list($this->sets));
        if ($this->from !== []) {
            $lines[] = 'FROM' . "\n" . $f->block($f->from($this->from));
        }
        if ($this->where !== null) {
            $lines[] = $f->clause('WHERE', $this->where);
        }
        if ($this->returning !== []) {
            $lines[] =
                'RETURNING' . "\n" . $f->block($f->list($this->returning));
        }

        return \implode("\n", $lines);
    }
}
