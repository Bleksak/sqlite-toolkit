<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Reindex extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public readonly ?Name $name,
        public readonly ?Name $db,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
