<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Pragma extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        public ?Name $db,
        public ?AbstractExpr $value,
        public ?string $word,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $name =
            ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
            . $this->name->toQuery($indent);
        if ($this->value !== null) {
            return 'PRAGMA '
            . $name
            . ' = '
            . $this->part($this->value, $indent);
        }

        return (
            'PRAGMA '
            . $name
            . ($this->word === null ? '' : ' = ' . $this->word)
        );
    }
}
