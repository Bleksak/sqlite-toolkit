<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class TypeName extends AbstractAstNode
{
    /**
     * @param string $raw full type text, e.g. "VARCHAR(255)"
     * @param int|null $precision first number in ( n [, m] ), if any
     * @param int|null $scale second number, if any
     */
    public function __construct(
        public string $raw,
        public ?int $precision,
        public ?int $scale,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string $raw,
        ?int $precision = null,
        ?int $scale = null,
    ): self {
        return new self(
            raw: $raw,
            precision: $precision,
            scale: $scale,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->raw;
    }
}
