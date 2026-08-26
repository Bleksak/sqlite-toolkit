<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $lines = [
            \implode(' ', \array_filter([
                'CREATE',
                $this->temp ? 'TEMP' : '',
                'VIEW',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $f->block(
                ($this->db === null ? '' : $this->db->render($f) . '.')
                    . $this->name->render($f),
            ),
        ];
        if ($this->columns !== []) {
            $lines[] = '(' . $f->inlineList($this->columns) . ')';
        }
        $lines[] = 'AS' . "\n" . $this->select->render($f);

        return \implode("\n", $lines);
    }
}
