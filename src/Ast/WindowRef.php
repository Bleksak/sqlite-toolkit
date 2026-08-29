<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class WindowRef extends AbstractAstNode
{
    public function __construct(
        public ?WindowSpec $spec,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        ?string $name = null,
        ?WindowSpec $spec = null,
    ): self {
        return new self($spec, Coerce::nameOrNull($name), 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        if ($this->name !== null) {
            return $this->name->toQuery($indent);
        }

        return $this->parens($this->part($this->spec, $indent), $indent);
    }
}
