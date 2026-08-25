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
}
