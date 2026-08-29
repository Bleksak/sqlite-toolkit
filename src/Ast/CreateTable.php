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
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|Name $name,
        TableBodyInterface $body,
        string|Name|null $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
    ): self {
        return new self(
            name: Coerce::name($name),
            body: $body,
            db: Coerce::nameOrNull($db),
            temp: $temp,
            ifNotExists: $ifNotExists,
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
