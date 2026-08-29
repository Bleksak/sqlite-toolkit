<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ReleaseSavepoint extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string|Name $name): self
    {
        return new self(name: Coerce::name($name), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'RELEASE ' . $this->name->toQuery($indent);
    }
}
