<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class FloatLiteral extends Expr
{
    /** Raw literal text, separators stripped. */
    public function __construct(
        public readonly string $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
