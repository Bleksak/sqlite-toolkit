<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Parameter extends Expr
{
    /**
     * @param string $prefix '?' ':' '@' '$' '#'
     * @param string $name '' for bare ?, digits for ?N
     * @param int|null $index 1-based, assigned by the parser
     */
    public function __construct(
        public readonly string $prefix,
        public readonly string $name,
        public readonly ?int $index,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
