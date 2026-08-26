<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Name extends AbstractExpr
{
    public function __construct(
        public string $text,
        public bool $quoted,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /** Render the identifier, re-quoting with double quotes when needed. */
    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return $this->quoted
            ? '"' . \str_replace('"', '""', $this->text) . '"'
            : $this->text;
    }
}
