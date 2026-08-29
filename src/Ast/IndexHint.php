<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class IndexHint extends AbstractAstNode
{
    public function __construct(
        public bool $notIndexed,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        bool $notIndexed = false,
        string|Name|null $name = null,
    ): self {
        return new self(
            notIndexed: $notIndexed,
            name: Coerce::nameOrNull($name),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->notIndexed || $this->name === null
            ? 'NOT INDEXED'
            : 'INDEXED BY ' . $this->name->toQuery($indent);
    }
}
