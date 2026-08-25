<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Pragma extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public readonly Name $name,
        public readonly ?Name $db,
        public readonly ?Expr $value,
        public readonly ?string $word,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
