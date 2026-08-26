<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class FloatLiteral extends AbstractExpr
{
    /** Raw literal text, separators stripped. */
    public function __construct(
        public string $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->value;
    }
}
