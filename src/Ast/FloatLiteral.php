<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class FloatLiteral extends AbstractExpr
{
    public function __construct(
        public string $value,
        public int $start,
        public int $end,
    ) {}

    public static function create(float $value): self
    {
        return new self((string) $value, 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->value;
    }
}
