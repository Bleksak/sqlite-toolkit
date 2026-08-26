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
        parent::__construct($start, $end);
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
