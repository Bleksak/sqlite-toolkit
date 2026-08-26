<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class TypeName extends AbstractAstNode
{
    /**
     * @param string $raw full type text, e.g. "VARCHAR(255)"
     * @param int|null $precision first number in ( n [, m] ), if any
     * @param int|null $scale second number, if any
     */
    public function __construct(
        public string $raw,
        public ?int $precision,
        public ?int $scale,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $this->raw;
    }
}
