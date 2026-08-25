<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Attach extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public readonly Expr $filename,
        public readonly Name $alias,
        public readonly ?Expr $key,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
