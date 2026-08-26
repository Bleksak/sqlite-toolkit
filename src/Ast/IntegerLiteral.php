<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class IntegerLiteral extends AbstractExpr
{
    /** Decimal text, separators stripped. */
    public function __construct(
        public string $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(int $value): self
    {
        return new self((string) $value, 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->value;
    }
}
