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
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->notIndexed || $this->name === null
            ? 'NOT INDEXED'
            : 'INDEXED BY ' . $this->name->toQuery($indent);
    }
}
