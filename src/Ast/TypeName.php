<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class TypeName extends AbstractAstNode
{
    /**
     * @param string $raw full type text, e.g. "VARCHAR(255)"
     * @param int|null $precision first number in ( n [, m] ), if any
     * @param int|null $scale second number, if any
     */
    public function __construct(
        public readonly string $raw,
        public readonly ?int $precision,
        public readonly ?int $scale,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
