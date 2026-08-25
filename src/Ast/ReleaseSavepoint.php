<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class ReleaseSavepoint extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public readonly Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
