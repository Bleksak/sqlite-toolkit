<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class StringLiteral extends Expr
{
    /**
     * @param string $value decoded ('' → ')
     */
    public function __construct(
        public readonly string $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
