<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class InTable extends AbstractAstNode implements InRhsInterface
{
    public function __construct(
        public readonly ?Name $name,
        public readonly ?Name $db,
        /** @var list<Expr> */
        public readonly array $funcArgs,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
