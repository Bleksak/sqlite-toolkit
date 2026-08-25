<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Attach extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public AbstractExpr $filename,
        public Name $alias,
        public ?AbstractExpr $key,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
