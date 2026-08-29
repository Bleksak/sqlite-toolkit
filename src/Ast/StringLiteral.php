<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class StringLiteral extends AbstractExpr
{
    /** @param string $value decoded ('' → ') */
    public function __construct(
        public string $value,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(string $value): self
    {
        return new self($value, 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return "'" . \str_replace("'", "''", $this->value) . "'";
    }
}
