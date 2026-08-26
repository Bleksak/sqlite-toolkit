<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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

    public static function create(string $text, bool $quoted = false): self
    {
        return new self($text, $quoted, 0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return $this->quoted
            ? '"' . \str_replace('"', '""', $this->text) . '"'
            : $this->text;
    }
}
