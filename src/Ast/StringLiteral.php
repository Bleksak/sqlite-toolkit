<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class StringLiteral extends AbstractExpr
{
    /**
     * @param string $value decoded ('' → ')
     */
    public function __construct(
        public string $value,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return "'" . \str_replace("'", "''", $this->value) . "'";
    }
}
