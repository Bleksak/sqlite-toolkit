<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\DropKind;

final readonly class Drop extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public DropKind $kind,
        public Name $name,
        public ?Name $db,
        public bool $ifExists,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $head =
            'DROP'
            . ' '
            . \strtoupper($this->kind->value)
            . ($this->ifExists ? ' IF EXISTS' : '');

        return $head
        . "\n"
        . $this->indented(
            ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
                . $this->name->toQuery($indent),
            $indent,
        );
    }
}
