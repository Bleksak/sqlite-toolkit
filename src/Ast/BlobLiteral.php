<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class BlobLiteral extends AbstractExpr
{
    public function __construct(
        public string $hex,
        public int $start,
        public int $end,
    ) {}

    public static function create(string $hex): self
    {
        return new self($hex, 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return "X'" . $this->hex . "'";
    }
}
