<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Join extends AstNode
{
    public function __construct(
        /** @var 'comma'|'inner'|'cross'|'natural'|'left'|'right'|'full' */
        public readonly string $type,
        public readonly ?Expr $on,
        /** @var list<Name>|null */
        public readonly ?array $using,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
