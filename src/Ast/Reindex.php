<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Reindex extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public ?Name $name,
        public ?Name $db,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|Name|null $name = null,
        string|Name|null $db = null,
    ): self {
        return new self(
            name: Coerce::nameOrNull($name),
            db: Coerce::nameOrNull($db),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->name === null
            ? 'REINDEX'
            : 'REINDEX '
            . ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
            . $this->name->toQuery($indent);
    }
}
