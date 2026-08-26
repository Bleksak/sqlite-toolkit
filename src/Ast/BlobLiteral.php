<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class BlobLiteral extends AbstractExpr
{
    /** Raw hex, no 0x/quotes. */
    public function __construct(
        public string $hex,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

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
