<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class BlobLiteral extends Expr
{
    /** Raw hex, no 0x/quotes. */
    public function __construct(
        public readonly string $hex,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
