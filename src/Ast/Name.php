<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Name extends AstNode
{
    public function __construct(
        public readonly string $text,
        public readonly bool $quoted,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
