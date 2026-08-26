<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
    public function toQuery(string $indent = '    '): string
    {
        $lines = [
            \implode(' ', \array_filter([
                'CREATE',
                $this->temp ? 'TEMP' : '',
                'TABLE',
                $this->ifNotExists ? 'IF NOT EXISTS' : '',
            ])),
            $this->indented(
                ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
                    . $this->name->toQuery($indent),
                $indent,
            ),
            $this->body->toQuery($indent),
        ];

        return \implode("\n", $lines);
    }
}
