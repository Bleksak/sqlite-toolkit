<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class CreateTable extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        public ?Name $db,
        public bool $temp,
        public bool $ifNotExists,
        public TableBodyInterface $body,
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
                'TABLE',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $f->block(
                ($this->db === null ? '' : $this->db->render($f) . '.')
                    . $this->name->render($f),
            ),
            $this->body->render($f),
        ];

        return \implode("\n", $lines);
    }
}
