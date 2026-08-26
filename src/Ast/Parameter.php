<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Parameter extends AbstractExpr
{
    /**
     * @param string $prefix '?' ':' '@' '$' '#'
     * @param string $name '' for bare ?, digits for ?N
     * @param int|null $index 1-based, assigned by the parser
     */
    public function __construct(
        public string $prefix,
        public string $name,
        public ?int $index,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $this->prefix . $this->name;
    }
}
